<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetInventory;
use App\Models\AssetInventoryItem;
use App\Models\BorrowingRecord;
use App\Models\BorrowingRequest;
use App\Models\MaintenanceRequest;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $assetStats = [
            'total' => Asset::count(),
            'available' => Asset::where('status', 'available')->count(),
            'borrowed' => Asset::where('status', 'borrowed')->count(),
            'maintenance' => Asset::where('status', 'maintenance')->count(),
            'by_status' => Asset::query()
                ->selectRaw('status, COUNT(*) as aggregate')
                ->groupBy('status')
                ->orderBy('status')
                ->pluck('aggregate', 'status'),
        ];

        $canBorrowingReport = $user->hasPermission('REPORTBORROWINGVIEW');
        $canMaintenanceReport = $user->hasPermission('REPORTMAINTENANCEVIEW');

        $borrowingStats = null;
        if ($canBorrowingReport) {
            $borrowingStats = [
                'pending' => BorrowingRequest::where('status', 'pending')->count(),
                'active' => BorrowingRecord::whereIn('status', ['active', 'overdue'])->count(),
                'overdue' => BorrowingRecord::where(function ($query) {
                    $query->where('status', 'overdue')
                        ->orWhere(fn ($subQuery) => $subQuery->where('due_at', '<', now())
                            ->where('status', 'active'));
                })->count(),
                'returned' => BorrowingRecord::where('status', 'returned')->count(),
            ];
        }

        $maintenanceStats = null;
        if ($canMaintenanceReport) {
            $maintenanceStats = [
                'open' => MaintenanceRequest::whereIn('status', ['open', 'assigned'])->count(),
                'in_progress' => MaintenanceRequest::where('status', 'in_progress')->count(),
                'completed' => MaintenanceRequest::where('status', 'completed')->count(),
            ];
        }

        $inventoryStats = [
            'in_progress' => AssetInventory::where('status', 'in_progress')->count(),
            'completed' => AssetInventory::where('status', 'completed')->count(),
            'missing' => AssetInventoryItem::where('status', 'missing')->count(),
            'discovered' => AssetInventoryItem::where('status', 'discovered')->count(),
        ];

        return view('reports.index', compact(
            'assetStats',
            'canBorrowingReport',
            'canMaintenanceReport',
            'borrowingStats',
            'maintenanceStats',
            'inventoryStats'
        ));
    }
}
