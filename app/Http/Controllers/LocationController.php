<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    public function index(Request $request)
    {
        $query = Location::query()->withCount(['assets', 'inventories']);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('building', 'like', "%{$search}%")
                    ->orWhere('room', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $locations = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('locations.index', compact('locations'));
    }

    public function create()
    {
        return view('locations.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'building' => ['nullable', 'string', 'max:255'],
            'floor' => ['nullable', 'string', 'max:100'],
            'room' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        Location::create($data);

        return redirect()->route('locations.index')->with('success', 'تم إنشاء الموقع بنجاح.');
    }

    public function edit(Location $location)
    {
        return view('locations.edit', compact('location'));
    }

    public function update(Request $request, Location $location)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'building' => ['nullable', 'string', 'max:255'],
            'floor' => ['nullable', 'string', 'max:100'],
            'room' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $location->update($data);

        return redirect()->route('locations.index')->with('success', 'تم تحديث الموقع بنجاح.');
    }

    public function destroy(Location $location)
    {
        if ($location->assets()->exists() || $location->inventories()->exists()) {
            return back()->with('error', 'لا يمكن حذف موقع مرتبط بأصول أو عمليات جرد. يمكنك تعطيله للاحتفاظ بالسجل.');
        }

        $location->delete();

        return redirect()->route('locations.index')->with('success', 'تم حذف الموقع حذفاً ناعماً.');
    }
}
