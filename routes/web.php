<?php

use App\Http\Controllers\AssetController;
use App\Models\Asset;
use App\Models\BorrowingRecord;
use App\Models\BorrowingRequest;
use App\Models\MaintenanceRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/dashboard'));

Route::get('/dashboard', function () {
    $assetTotal = Asset::count();
    $assetAvailable = Asset::where('status', 'available')->count();
    $assetBorrowed = Asset::where('status', 'borrowed')->count();
    $assetMaintenance = Asset::where('status', 'maintenance')->count();
    $assetDamaged = Asset::where('status', 'damaged')->count();

    $pendingBorrowings = BorrowingRequest::where('status', 'pending')->count();
    $activeBorrowings = BorrowingRecord::whereIn('status', ['active', 'overdue'])->count();
    $overdueBorrowings = BorrowingRecord::where('status', 'overdue')->count();
    $openMaintenance = MaintenanceRequest::whereNotIn('status', ['completed', 'cancelled'])->count();

    $recentActivities = DB::table('activity_logs')
        ->orderByDesc('created_at')
        ->limit(7)
        ->get();

    return view('dashboard.index', compact(
        'assetTotal',
        'assetAvailable',
        'assetBorrowed',
        'assetMaintenance',
        'assetDamaged',
        'pendingBorrowings',
        'activeBorrowings',
        'overdueBorrowings',
        'openMaintenance',
        'recentActivities'
    ));
});

Route::get('/assets', [AssetController::class, 'index']);
Route::get('/assets/create', [AssetController::class, 'create']);
Route::post('/assets', [AssetController::class, 'store']);
Route::get('/assets/{asset}/edit', [AssetController::class, 'edit']);
Route::put('/assets/{asset}', [AssetController::class, 'update']);
Route::delete('/assets/{asset}', [AssetController::class, 'destroy']);
Route::get('/assets/{asset}', [AssetController::class, 'show']);

// Existing module entry points are retained until their workflows are connected.
foreach ([
    'locations' => 'إدارة المواقع والمستودعات',
    'locations/create' => 'إضافة موقع',
    'borrowings' => 'الاستعارة والإرجاع',
    'borrowings/create' => 'إنشاء طلب استعارة',
    'maintenance' => 'الصيانة والأعطال',
    'maintenance/create' => 'تسجيل بلاغ صيانة',
    'users' => 'إدارة المستخدمين',
    'reports' => 'التقارير والإحصائيات',
] as $uri => $label) {
    Route::get('/'.$uri, function () use ($label) {
        return view('modules.pending', compact('label'));
    });
}

foreach ([
    'categories' => 'إدارة التصنيفات',
    'inventories' => 'الجرد والتحقق',
    'qr' => 'إدارة رموز QR',
    'inspections' => 'الفحص والحالة التشغيلية',
    'history' => 'سجل دورة حياة الأصول',
    'roles' => 'الأدوار والصلاحيات',
    'notifications' => 'الإشعارات والتنبيهات',
    'audit' => 'سجل الأنشطة والتدقيق',
    'settings' => 'إعدادات النظام',
] as $uri => $label) {
    Route::get('/'.$uri, function () use ($label) {
        return view('modules.pending', compact('label'));
    });
}
