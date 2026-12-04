<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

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
            'purchase_currency' => ['required_with:purchase_cost', 'nullable', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'administrative_status' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['available', 'borrowed', 'maintenance', 'damaged', 'retired'])],
            'condition_status' => ['required', Rule::in(['excellent', 'good', 'fair', 'poor', 'damaged'])],
        ]);

        $data['created_by'] = Auth::id();
        Asset::create($data);

        return redirect()->route('assets.index')->with('success', 'تمت إضافة الأصل بنجاح.');
    }

    public function show(Asset $asset)
    {
        $asset->load([
            'category',
            'location',
            'creator',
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
            'purchase_currency' => ['required_with:purchase_cost', 'nullable', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'administrative_status' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['available', 'borrowed', 'maintenance', 'damaged', 'retired'])],
            'condition_status' => ['required', Rule::in(['excellent', 'good', 'fair', 'poor', 'damaged'])],
        ]);

        $asset->update($data);

        return redirect()->route('assets.show', $asset)->with('success', 'تم تحديث بيانات الأصل بنجاح.');
    }

    public function destroy(Asset $asset)
    {
        if ($asset->borrowingRequests()->exists()
            || $asset->borrowingRecords()->exists()
            || $asset->maintenanceRequests()->exists()
            || $asset->maintenanceRecords()->exists()
            || $asset->inspections()->exists()
            || $asset->history()->exists()) {
            return back()->with('error', 'لا يمكن حذف أصل مرتبط بسجلات تشغيلية أو تاريخية. استخدم الأرشفة أو إخراج الأصل من الخدمة.');
        }

        $asset->delete();

        return redirect()->route('assets.index')->with('success', 'تمت أرشفة الأصل.');
    }
}
