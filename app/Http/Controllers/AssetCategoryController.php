<?php

namespace App\Http\Controllers;

use App\Models\AssetCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssetCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = AssetCategory::query()->withCount([
            'assets as active_assets_count' => fn ($builder) => $builder->where('status', '!=', 'retired'),
            'assets',
        ]);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $categories = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('categories.index', compact('categories'));
    }

    public function create()
    {
        return view('categories.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('asset_categories', 'name')],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        AssetCategory::create($data);

        return redirect()->route('categories.index')->with('success', 'تم إنشاء التصنيف بنجاح.');
    }

    public function edit(AssetCategory $category)
    {
        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, AssetCategory $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('asset_categories', 'name')->ignore($category->id)],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $category->update($data);

        return redirect()->route('categories.index')->with('success', 'تم تحديث التصنيف بنجاح.');
    }

    public function destroy(AssetCategory $category)
    {
        if ($category->assets()->where('status', '!=', 'retired')->exists()) {
            return back()->with('error', 'لا يمكن حذف هذا التصنيف لأنه مرتبط بأصول ما زالت ضمن الاستخدام. عطّل التصنيف بدلاً من حذفه.');
        }

        $category->delete();

        return redirect()->route('categories.index')->with('success', 'تم حذف التصنيف حذفاً ناعماً مع الاحتفاظ بالسجلات.');
    }
}
