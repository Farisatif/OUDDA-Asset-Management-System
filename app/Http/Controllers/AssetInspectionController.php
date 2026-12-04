<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\AssetInspection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AssetInspectionController extends Controller
{
    public function index(Request $request)
    {
        $query = AssetInspection::query()->with(['asset', 'inspector', 'inventoryItem']);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->whereHas('asset', fn ($asset) => $asset
                ->where('name', 'like', "%{$search}%")
                ->orWhere('asset_tag', 'like', "%{$search}%")
                ->orWhere('serial_number', 'like', "%{$search}%"));
        }

        if ($request->filled('inspection_type')) {
            $query->where('inspection_type', $request->string('inspection_type')->toString());
        }

        if ($request->filled('condition_status')) {
            $query->where('condition_status', $request->string('condition_status')->toString());
        }

        $canReviewAll = $request->user()->hasPermission('INSPECTION_REVIEW');
        if (!$canReviewAll) {
            $query->where('inspected_by', $request->user()->id);
        }

        $inspections = $query->latest('inspected_at')->paginate(20)->withQueryString();

        return view('inspections.index', compact('inspections'));
    }

    public function create()
    {
        $assets = Asset::query()->orderBy('asset_tag')->get([
            'id', 'asset_tag', 'name', 'status', 'condition_status',
        ]);

        return view('inspections.create', compact('assets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_id' => ['required', Rule::exists('assets', 'id')->whereNull('deleted_at')],
            'inspection_type' => ['required', Rule::in(['routine', 'damage'])],
            'condition_status' => ['required', Rule::in(['excellent', 'good', 'fair', 'poor', 'damaged'])],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);

        $inspection = DB::transaction(function () use ($request, $data): AssetInspection {
            $asset = Asset::query()->lockForUpdate()->findOrFail($data['asset_id']);

            $inspection = AssetInspection::create([
                'asset_id' => $asset->id,
                'inspected_by' => $request->user()->id,
                'inspection_type' => $data['inspection_type'],
                'condition_status' => $data['condition_status'],
                'notes' => $data['notes'] ?? null,
                'inspected_at' => now(),
            ]);

            $oldCondition = $asset->condition_status;
            $asset->update(['condition_status' => $data['condition_status']]);

            if ($data['condition_status'] === 'damaged' && !in_array($asset->status, ['borrowed', 'maintenance', 'retired'], true)) {
                $asset->update(['status' => 'damaged']);
            }

            AssetHistory::create([
                'asset_id' => $asset->id,
                'user_id' => $request->user()->id,
                'event_type' => 'inspected',
                'description' => 'تسجيل فحص '.$data['inspection_type'].' للأصل',
                'old_values' => ['condition_status' => $oldCondition],
                'new_values' => [
                    'condition_status' => $data['condition_status'],
                    'inspection_type' => $data['inspection_type'],
                    'inspection_id' => $inspection->id,
                    'notes' => $data['notes'] ?? null,
                ],
                'event_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'inspection.created',
                'entity_type' => AssetInspection::class,
                'entity_id' => $inspection->id,
                'description' => 'تسجيل نتيجة فحص مرتبطة بأصل',
                'new_values' => $inspection->only([
                    'asset_id', 'inspection_type', 'condition_status', 'inspected_at',
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $inspection;
        });

        return redirect()->route('inspections.index')->with('success', 'تم تسجيل الفحص وتحديث سجل الأصل.');
    }
}
