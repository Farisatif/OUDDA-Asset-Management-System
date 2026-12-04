<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\AssetInspection;
use App\Models\AssetInventory;
use App\Models\AssetInventoryItem;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssetInventoryController extends Controller
{
    public function index(Request $request)
    {
        $query = AssetInventory::query()
            ->with(['location', 'responsibleUser'])
            ->withCount([
                'items',
                'items as found_count' => fn ($builder) => $builder->where('status', 'found'),
                'items as missing_count' => fn ($builder) => $builder->where('status', 'missing'),
                'items as discovered_count' => fn ($builder) => $builder->where('status', 'discovered'),
                'items as pending_count' => fn ($builder) => $builder->where('status', 'expected'),
            ]);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhereHas('location', fn ($location) => $location->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $inventories = $query->latest()->paginate(15)->withQueryString();

        return view('inventories.index', compact('inventories'));
    }

    public function create()
    {
        $locations = Location::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'building', 'room']);

        return view('inventories.create', compact('locations'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'location_id' => ['required', Rule::exists('asset_locations', 'id')->where('status', 'active')->whereNull('deleted_at')],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);

        $inventory = DB::transaction(function () use ($data, $request): AssetInventory {
            $location = Location::query()->lockForUpdate()->findOrFail($data['location_id']);

            if ($location->status !== 'active') {
                throw ValidationException::withMessages(['location_id' => 'الموقع غير نشط ولا يمكن بدء جرد له.']);
            }

            $inventory = AssetInventory::create([
                'name' => $data['name'],
                'location_id' => $location->id,
                'responsible_user_id' => $request->user()->id,
                'started_at' => now(),
                'status' => 'in_progress',
                'notes' => $data['notes'] ?? null,
            ]);

            $expectedAssets = Asset::query()
                ->where('location_id', $location->id)
                ->whereNotIn('status', ['retired', 'borrowed'])
                ->get(['id']);

            foreach ($expectedAssets as $asset) {
                AssetInventoryItem::create([
                    'inventory_id' => $inventory->id,
                    'asset_id' => $asset->id,
                    'status' => 'expected',
                ]);
            }

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'inventory.started',
                'entity_type' => AssetInventory::class,
                'entity_id' => $inventory->id,
                'description' => 'بدء عملية جرد لموقع محدد',
                'new_values' => [
                    'name' => $inventory->name,
                    'location_id' => $location->id,
                    'expected_assets_count' => $expectedAssets->count(),
                    'status' => 'in_progress',
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $inventory;
        });

        return redirect()->route('inventories.show', $inventory)->with('success', 'بدأت عملية الجرد وأضيفت الأصول المتوقعة من الموقع المحدد.');
    }

    public function show(AssetInventory $inventory)
    {
        $inventory->load(['location', 'responsibleUser']);
        $items = $inventory->items()
            ->with('asset')
            ->orderByRaw("CASE status WHEN 'expected' THEN 0 WHEN 'missing' THEN 1 WHEN 'found' THEN 2 ELSE 3 END")
            ->paginate(30);

        $stats = [
            'expected' => $inventory->items()->whereNotNull('asset_id')->count(),
            'found' => $inventory->items()->where('status', 'found')->count(),
            'missing' => $inventory->items()->where('status', 'missing')->count(),
            'discovered' => $inventory->items()->where('status', 'discovered')->count(),
            'pending' => $inventory->items()->where('status', 'expected')->count(),
        ];

        return view('inventories.show', compact('inventory', 'items', 'stats'));
    }

    public function updateItem(Request $request, AssetInventory $inventory, AssetInventoryItem $item)
    {
        abort_unless($item->inventory_id === $inventory->id, 404);
        abort_unless($inventory->status === 'in_progress', 409, 'عملية الجرد ليست مفتوحة للتعديل.');

        $data = $request->validate([
            'status' => ['required', Rule::in(['found', 'missing'])],
            'notes' => ['nullable', 'string', 'max:5000'],
            'condition_status' => ['nullable', Rule::in(['excellent', 'good', 'fair', 'poor', 'damaged'])],
        ]);

        DB::transaction(function () use ($request, $inventory, $item, $data): void {
            $lockedItem = AssetInventoryItem::query()->lockForUpdate()->findOrFail($item->id);

            if ($lockedItem->inventory_id !== $inventory->id || $lockedItem->status === 'discovered') {
                throw ValidationException::withMessages(['status' => 'عنصر الجرد غير صالح لهذا الإجراء.']);
            }

            $oldStatus = $lockedItem->status;
            $lockedItem->update([
                'status' => $data['status'],
                'notes' => $data['notes'] ?? null,
                'checked_at' => now(),
            ]);

            if ($data['status'] === 'found' && !empty($data['condition_status']) && $lockedItem->asset_id) {
                AssetInspection::create([
                    'asset_id' => $lockedItem->asset_id,
                    'inspected_by' => $request->user()->id,
                    'inventory_item_id' => $lockedItem->id,
                    'inspection_type' => 'routine',
                    'condition_status' => $data['condition_status'],
                    'notes' => $data['notes'] ?? null,
                    'inspected_at' => now(),
                ]);

                $asset = Asset::query()->lockForUpdate()->findOrFail($lockedItem->asset_id);
                $oldCondition = $asset->condition_status;
                $asset->update([
                    'condition_status' => $data['condition_status'],
                    'status' => $data['condition_status'] === 'damaged' && !in_array($asset->status, ['borrowed', 'maintenance', 'retired'], true)
                        ? 'damaged'
                        : $asset->status,
                ]);

                AssetHistory::create([
                    'asset_id' => $asset->id,
                    'user_id' => $request->user()->id,
                    'event_type' => 'inventory_inspected',
                    'description' => 'فحص الأصل أثناء عملية الجرد رقم '.$inventory->id,
                    'old_values' => ['condition_status' => $oldCondition],
                    'new_values' => ['condition_status' => $data['condition_status']],
                    'event_at' => now(),
                ]);
            }

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'inventory.item_checked',
                'entity_type' => AssetInventoryItem::class,
                'entity_id' => $lockedItem->id,
                'description' => 'تحديث نتيجة التحقق من أصل أثناء الجرد',
                'old_values' => ['status' => $oldStatus],
                'new_values' => [
                    'status' => $data['status'],
                    'notes' => $data['notes'] ?? null,
                    'condition_status' => $data['condition_status'] ?? null,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'تم حفظ نتيجة التحقق من الأصل.');
    }

    public function addDiscovered(Request $request, AssetInventory $inventory)
    {
        abort_unless($inventory->status === 'in_progress', 409, 'عملية الجرد ليست مفتوحة للتعديل.');

        $data = $request->validate([
            'discovered_asset_description' => ['required', 'string', 'min:3', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $item = DB::transaction(function () use ($request, $inventory, $data): AssetInventoryItem {
            $locked = AssetInventory::query()->lockForUpdate()->findOrFail($inventory->id);

            if ($locked->status !== 'in_progress') {
                throw ValidationException::withMessages(['status' => 'عملية الجرد لم تعد مفتوحة.']);
            }

            $item = AssetInventoryItem::create([
                'inventory_id' => $locked->id,
                'asset_id' => null,
                'status' => 'discovered',
                'discovered_asset_description' => $data['discovered_asset_description'],
                'notes' => $data['notes'] ?? null,
                'checked_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'inventory.asset_discovered',
                'entity_type' => AssetInventoryItem::class,
                'entity_id' => $item->id,
                'description' => 'تسجيل أصل مكتشف غير موجود في السجل المتوقع',
                'new_values' => $item->only(['inventory_id', 'status', 'discovered_asset_description', 'notes']),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $item;
        });

        return back()->with('success', 'تم تسجيل الأصل المكتشف، ويمكن إنشاء سجله الرسمي لاحقاً بعد التحقق من بياناته.');
    }

    public function complete(Request $request, AssetInventory $inventory)
    {
        $data = $request->validate([
            'results' => ['nullable', 'string', 'max:10000'],
        ]);

        DB::transaction(function () use ($request, $inventory, $data): void {
            $locked = AssetInventory::query()->lockForUpdate()->findOrFail($inventory->id);

            if ($locked->status !== 'in_progress') {
                throw ValidationException::withMessages(['status' => 'عملية الجرد ليست في حالة تسمح بالإغلاق.']);
            }

            $pending = $locked->items()->where('status', 'expected')->count();

            if ($pending > 0) {
                throw ValidationException::withMessages([
                    'status' => 'لا يمكن إغلاق الجرد قبل تحديد نتيجة كل أصل متوقع. عدد العناصر المعلقة: '.$pending,
                ]);
            }

            $summary = [
                'expected' => $locked->items()->whereNotNull('asset_id')->count(),
                'found' => $locked->items()->where('status', 'found')->count(),
                'missing' => $locked->items()->where('status', 'missing')->count(),
                'discovered' => $locked->items()->where('status', 'discovered')->count(),
                'notes' => $data['results'] ?? null,
            ];

            $locked->update([
                'status' => 'completed',
                'completed_at' => now(),
                'results' => $summary,
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'inventory.completed',
                'entity_type' => AssetInventory::class,
                'entity_id' => $locked->id,
                'description' => 'إغلاق عملية الجرد بعد معالجة جميع الأصول المتوقعة',
                'new_values' => $summary,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('inventories.show', $inventory)->with('success', 'اكتملت عملية الجرد وحُفظت نتائجها.');
    }
}
