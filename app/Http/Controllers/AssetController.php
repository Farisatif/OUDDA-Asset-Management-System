<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetHistory;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $query = Asset::query()->with(['category', 'location']);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('asset_tag', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('manufacturer', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->integer('location_id'));
        }

        $sort = $request->string('sort')->toString();
        $sortColumn = in_array($sort, ['name', 'asset_tag', 'created_at', 'status'], true)
            ? $sort
            : 'created_at';
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';

        $assets = $query->orderBy($sortColumn, $direction)->paginate(15)->withQueryString();
        $categories = AssetCategory::query()->orderBy('name')->get();
        $locations = Location::query()->orderBy('name')->get();

        return view('assets.index', compact('assets', 'categories', 'locations'));
    }

    public function create()
    {
        $categories = AssetCategory::where('status', 'active')->orderBy('name')->get();
        $locations = Location::where('status', 'active')->orderBy('name')->get();

        return view('assets.create', compact('categories', 'locations'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'asset_tag' => ['required', 'string', 'max:100', 'unique:assets,asset_tag'],
            'category_id' => [
                'required',
                Rule::exists('asset_categories', 'id')->where('status', 'active')->whereNull('deleted_at'),
            ],
            'location_id' => [
                'nullable',
                Rule::exists('asset_locations', 'id')->where('status', 'active')->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'purchase_currency' => ['nullable', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'administrative_status' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['available', 'borrowed', 'maintenance', 'damaged', 'retired'])],
            'condition_status' => ['required', Rule::in(['excellent', 'good', 'fair', 'poor', 'damaged'])],
        ]);

        $asset = DB::transaction(function () use ($data, $request): Asset {
            $data['created_by'] = Auth::id();
            $asset = Asset::create($data);

            $snapshot = $asset->only([
                'name', 'asset_tag', 'category_id', 'location_id', 'serial_number',
                'manufacturer', 'model', 'purchase_date', 'purchase_cost',
                'administrative_status', 'status', 'condition_status',
            ]);

            AssetHistory::create([
                'asset_id' => $asset->id,
                'user_id' => $request->user()->id,
                'event_type' => 'created',
                'description' => 'تسجيل أصل جديد في السجل المركزي',
                'old_values' => [],
                'new_values' => $snapshot,
                'event_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'asset.created',
                'entity_type' => Asset::class,
                'entity_id' => $asset->id,
                'description' => 'إنشاء سجل أصل جديد',
                'new_values' => $snapshot,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $asset;
        });

        return redirect()->route('assets.show', $asset)->with('success', 'تمت إضافة الأصل وتسجيله في سجل دورة الحياة.');
    }

    public function show(Asset $asset)
    {
        $asset->load([
            'category',
            'location',
            'creator',
            'retiredBy',
            'attachments',
            'inspections' => fn ($query) => $query->latest('inspected_at'),
            'history' => fn ($query) => $query->latest('event_at'),
            'borrowingRequests' => fn ($query) => $query->latest(),
            'maintenanceRequests' => fn ($query) => $query->latest(),
        ]);

        return view('assets.show', compact('asset'));
    }

    public function edit(Asset $asset)
    {
        $categories = AssetCategory::where('status', 'active')->orderBy('name')->get();
        $locations = Location::where('status', 'active')->orderBy('name')->get();

        return view('assets.edit', compact('asset', 'categories', 'locations'));
    }

    public function update(Request $request, Asset $asset)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'asset_tag' => ['required', 'string', 'max:100', Rule::unique('assets', 'asset_tag')->ignore($asset->id)],
            'category_id' => [
                'required',
                Rule::exists('asset_categories', 'id')
                    ->where(fn ($query) => $query->where('status', 'active')->orWhere('id', $asset->category_id))
                    ->whereNull('deleted_at'),
            ],
            'location_id' => [
                'nullable',
                Rule::exists('asset_locations', 'id')
                    ->where(fn ($query) => $query->where('status', 'active')->orWhere('id', $asset->location_id))
                    ->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'purchase_currency' => ['nullable', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'administrative_status' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['available', 'borrowed', 'maintenance', 'damaged', 'retired'])],
            'condition_status' => ['required', Rule::in(['excellent', 'good', 'fair', 'poor', 'damaged'])],
        ]);

        if ($asset->status === 'retired') {
            abort(403, 'الأصل خارج الخدمة ولا يمكن تعديل حالته من نموذج التعديل العام.');
        }

        if ($data['status'] === 'retired' && $asset->status !== 'retired') {
            return back()->withErrors([
                'status' => 'إخراج الأصل من الخدمة عملية مستقلة تتطلب سبباً ومسؤولاً وتاريخاً. استخدم نموذج إخراج الأصل.',
            ])->withInput();
        }

        if ($data['status'] !== $asset->status) {
            abort_unless($request->user()->hasPermission('ASSETCHANGESTATUS'), 403, 'لا تملك صلاحية تغيير حالة الأصل.');
        }

        if (($data['location_id'] ?? null) != $asset->location_id) {
            abort_unless($request->user()->hasPermission('ASSET_TRANSFER'), 403, 'لا تملك صلاحية نقل الأصل بين المواقع.');
        }

        $oldValues = $asset->only([
            'name', 'asset_tag', 'category_id', 'location_id', 'serial_number',
            'manufacturer', 'model', 'purchase_date', 'purchase_cost',
            'administrative_status', 'status', 'condition_status',
        ]);

        DB::transaction(function () use ($data, $asset, $request, $oldValues): void {
            $asset->update($data);

            $newValues = $asset->only(array_keys($oldValues));
            $changed = [];

            foreach ($newValues as $key => $value) {
                if (($oldValues[$key] ?? null) != $value) {
                    $changed[$key] = ['old' => $oldValues[$key] ?? null, 'new' => $value];
                }
            }

            if ($changed !== []) {
                $locationChanged = array_key_exists('location_id', $changed);
                $statusChanged = array_key_exists('status', $changed);

                AssetHistory::create([
                    'asset_id' => $asset->id,
                    'user_id' => $request->user()->id,
                    'event_type' => $locationChanged ? 'transferred' : ($statusChanged ? 'status_changed' : 'updated'),
                    'description' => $locationChanged
                        ? 'نقل الأصل إلى موقع آخر'
                        : ($statusChanged ? 'تغيير الحالة التشغيلية للأصل' : 'تحديث بيانات الأصل'),
                    'old_values' => $oldValues,
                    'new_values' => $newValues,
                    'event_at' => now(),
                ]);

                ActivityLog::create([
                    'user_id' => $request->user()->id,
                    'action' => 'asset.updated',
                    'entity_type' => Asset::class,
                    'entity_id' => $asset->id,
                    'description' => 'تحديث سجل أصل',
                    'old_values' => $oldValues,
                    'new_values' => $newValues,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => now(),
                ]);
            }
        });

        return redirect()->route('assets.show', $asset)->with('success', 'تم تحديث بيانات الأصل وتوثيق التغيير.');
    }


    public function retire(Request $request, Asset $asset)
    {
        $data = $request->validate([
            'retirement_reason' => ['required', 'string', 'min:5', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $asset, $data): void {
            $locked = Asset::query()->lockForUpdate()->findOrFail($asset->id);

            if ($locked->status === 'retired') {
                abort(409, 'الأصل مسجل بالفعل كخارج الخدمة.');
            }

            if (in_array($locked->status, ['borrowed', 'maintenance'], true)
                || $locked->borrowingRecords()->whereIn('status', ['active', 'overdue'])->exists()
                || $locked->maintenanceRequests()->whereIn('status', ['open', 'assigned', 'in_progress'])->exists()) {
                throw ValidationException::withMessages([
                    'retirement_reason' => 'لا يمكن إخراج أصل مستعار أو قيد الصيانة. أغلق العملية التشغيلية أولاً.',
                ]);
            }

            $oldValues = [
                'status' => $locked->status,
                'condition_status' => $locked->condition_status,
            ];

            $locked->update([
                'status' => 'retired',
                'retirement_reason' => $data['retirement_reason'],
                'retired_at' => now(),
                'retired_by' => $request->user()->id,
            ]);

            $newValues = [
                'status' => 'retired',
                'retirement_reason' => $locked->retirement_reason,
                'retired_at' => $locked->retired_at,
                'retired_by' => $request->user()->id,
            ];

            AssetHistory::create([
                'asset_id' => $locked->id,
                'user_id' => $request->user()->id,
                'event_type' => 'retired',
                'description' => 'إخراج الأصل من الخدمة: '.$data['retirement_reason'],
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'event_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'asset.retired',
                'entity_type' => Asset::class,
                'entity_id' => $locked->id,
                'description' => 'إخراج أصل من الخدمة',
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('assets.show', $asset)->with('success', 'تم إخراج الأصل من الخدمة وتوثيق السبب والمسؤول والتاريخ.');
    }

    public function destroy(Request $request, Asset $asset)
    {
        if ($asset->borrowingRequests()->exists()
            || $asset->borrowingRecords()->exists()
            || $asset->maintenanceRequests()->exists()
            || $asset->maintenanceRecords()->exists()
            || $asset->inspections()->exists()
            || $asset->history()->exists()
            || $asset->inventoryItems()->exists()
            || $asset->attachments()->exists()) {
            return back()->with('error', 'لا يمكن حذف أصل مرتبط بسجلات تشغيلية أو تاريخية أو مرفقات. استخدم إخراج الأصل من الخدمة بدلاً من الحذف.');
        }

        DB::transaction(function () use ($request, $asset): void {
            $old = ['status' => $asset->status];
            $asset->delete();

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'asset.archived',
                'entity_type' => Asset::class,
                'entity_id' => $asset->id,
                'description' => 'أرشفة سجل أصل غير مرتبط بعمليات',
                'old_values' => $old,
                'new_values' => ['deleted_at' => now()],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('assets.index')->with('success', 'تمت أرشفة الأصل.');
    }
}
