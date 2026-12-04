<?php

namespace App\\Http\\Controllers;

use App\\Models\\Asset;
use App\\Models\\AssetCategory;
use App\\Models\\Location;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Auth;
use Illuminate\\Validation\\Rule;

class AssetController extends Controller
{
    public function index()
    {
        $assets = Asset::with(['category', 'location'])
            ->latest()
            ->paginate(25);

        return view('assets.index', compact('assets'));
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
            'category_id' => ['required', 'exists:asset_categories,id'],
            'location_id' => ['nullable', 'exists:asset_locations,id'],
            'description' => ['nullable', 'string'],
            // Serial-number uniqueness remains optional until the institution
            // approves the rule required by SRS DR-032.
            'serial_number' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'purchase_currency' => [
                'required_with:purchase_cost',
                'nullable',
                'string',
                'size:3',
                'regex:/^[A-Z]{3}$/',
            ],
            'administrative_status' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'status' => [
                'required',
                Rule::in(['available', 'borrowed', 'maintenance', 'damaged', 'retired']),
            ],
            'condition_status' => [
                'required',
                Rule::in(['excellent', 'good', 'fair', 'poor', 'damaged']),
            ],
        ]);

        $data['created_by'] = Auth::id();

        Asset::create($data);

        return redirect('/assets')->with('success', 'تمت إضافة الأصل بنجاح');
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
            'asset_tag' => [
                'required',
                'string',
                'max:100',
                Rule::unique('assets', 'asset_tag')->ignore($asset->id),
            ],
            'category_id' => ['required', 'exists:asset_categories,id'],
            'location_id' => ['nullable', 'exists:asset_locations,id'],
            'description' => ['nullable', 'string'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'purchase_currency' => [
                'required_with:purchase_cost',
                'nullable',
                'string',
                'size:3',
                'regex:/^[A-Z]{3}$/',
            ],
            'administrative_status' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'status' => [
                'required',
                Rule::in(['available', 'borrowed', 'maintenance', 'damaged', 'retired']),
            ],
            'condition_status' => [
                'required',
                Rule::in(['excellent', 'good', 'fair', 'poor', 'damaged']),
            ],
        ]);

        $asset->update($data);

        return redirect('/assets')->with('success', 'تم تعديل الأصل بنجاح');
    }

    public function destroy(Asset $asset)
    {
        // Asset uses SoftDeletes so its lifecycle and linked records remain.
        $asset->delete();

        return redirect('/assets')->with('success', 'تم حذف الأصل بنجاح');
    }
}
