<?php

use App\Http\Controllers\AssetCategoryController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\LocationController;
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
    $openMaintenance = MaintenanceRequest::whereNotIn('status', ['completed', 'rejected'])->count();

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
})->name('dashboard');

Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
Route::get('/assets/create', [AssetController::class, 'create'])->name('assets.create');
Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])->name('assets.edit');
Route::put('/assets/{asset}', [AssetController::class, 'update'])->name('assets.update');
Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])->name('assets.destroy');
Route::get('/assets/{asset}', [AssetController::class, 'show'])->name('assets.show');

Route::get('/categories', [AssetCategoryController::class, 'index'])->name('categories.index');
Route::get('/categories/create', [AssetCategoryController::class, 'create'])->name('categories.create');
Route::post('/categories', [AssetCategoryController::class, 'store'])->name('categories.store');
Route::get('/categories/{category}/edit', [AssetCategoryController::class, 'edit'])->name('categories.edit');
Route::put('/categories/{category}', [AssetCategoryController::class, 'update'])->name('categories.update');
Route::delete('/categories/{category}', [AssetCategoryController::class, 'destroy'])->name('categories.destroy');

Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
Route::get('/locations/create', [LocationController::class, 'create'])->name('locations.create');
Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
Route::get('/locations/{location}/edit', [LocationController::class, 'edit'])->name('locations.edit');
Route::put('/locations/{location}', [LocationController::class, 'update'])->name('locations.update');
Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');

// Other SRS modules are kept visible while their complete workflows are implemented.
foreach ([
    'borrowings' => 'الاستعارة والإرجاع',
    'borrowings/create' => 'إنشاء طلب استعارة',
    'maintenance' => 'الصيانة والأعطال',
    'maintenance/create' => 'تسجيل بلاغ صيانة',
    'users' => 'إدارة المستخدمين',
    'reports' => 'التقارير والإحصائيات',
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
