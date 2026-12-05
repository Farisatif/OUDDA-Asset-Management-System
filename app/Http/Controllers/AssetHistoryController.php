<?php

namespace App\Http\Controllers;

use App\Models\AssetHistory;
use Illuminate\Http\Request;

class AssetHistoryController extends Controller
{
    public function index(Request $request)
    {
        $query = AssetHistory::query()->with(['asset', 'actor']);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->whereHas('asset', fn ($asset) => $asset
                ->where('name', 'like', "%{$search}%")
                ->orWhere('asset_tag', 'like', "%{$search}%")
                ->orWhere('serial_number', 'like', "%{$search}%"));
        }

        if ($request->filled('event_type')) {
            $query->where('event_type', $request->string('event_type')->toString());
        }

        $eventTypes = AssetHistory::query()
            ->select('event_type')
            ->distinct()
            ->orderBy('event_type')
            ->pluck('event_type');

        $events = $query->latest('event_at')->paginate(25)->withQueryString();

        return view('history.index', compact('events', 'eventTypes'));
    }
}
