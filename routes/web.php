<?php

use App\Http\Controllers\AssetCategoryController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetHistoryController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AssetInventoryController;
use App\Http\Controllers\AssetInspectionController;
use App\Http\Controllers\AssetQrController;
use App\Http\Controllers\BorrowingController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SystemSettingsController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ReportController;
use App\Models\Asset;
use App\Models\BorrowingRecord;
use App\Models\BorrowingRequest;
use App\Models\MaintenanceRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:5,1')->name('password.updateRecovery');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('login.store');
});

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/account/password', [PasswordController::class, 'update'])
        ->middleware('throttle:5,1')
        ->name('password.update');

    Route::get('/', fn () => redirect()->route('dashboard'));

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
    })->middleware('permission:REPORTDASHBOARDVIEW')->name('dashboard');

    Route::get('/assets', [AssetController::class, 'index'])
        ->middleware('permission:ASSET_VIEW')->name('assets.index');
    Route::get('/assets/create', [AssetController::class, 'create'])
        ->middleware('permission:ASSET_CREATE')->name('assets.create');
    Route::post('/assets', [AssetController::class, 'store'])
        ->middleware('permission:ASSET_CREATE')->name('assets.store');
    Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])
        ->middleware('permission:ASSET_UPDATE')->name('assets.edit');
    Route::put('/assets/{asset}', [AssetController::class, 'update'])
        ->middleware('permission:ASSET_UPDATE')->name('assets.update');
    Route::post('/assets/{asset}/retire', [AssetController::class, 'retire'])
        ->middleware('permission:ASSET_RETIRE')->name('assets.retire');
    Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])
        ->middleware('permission:ASSET_ARCHIVE')->name('assets.destroy');
    Route::get('/assets/{asset}', [AssetController::class, 'show'])
        ->middleware('permission:ASSET_VIEW')->name('assets.show');

    Route::get('/categories', [AssetCategoryController::class, 'index'])
        ->middleware('permission:CATEGORY_VIEW')->name('categories.index');
    Route::get('/categories/create', [AssetCategoryController::class, 'create'])
        ->middleware('permission:CATEGORY_CREATE')->name('categories.create');
    Route::post('/categories', [AssetCategoryController::class, 'store'])
        ->middleware('permission:CATEGORY_CREATE')->name('categories.store');
    Route::get('/categories/{category}/edit', [AssetCategoryController::class, 'edit'])
        ->middleware('permission:CATEGORY_UPDATE')->name('categories.edit');
    Route::put('/categories/{category}', [AssetCategoryController::class, 'update'])
        ->middleware('permission:CATEGORY_UPDATE')->name('categories.update');
    Route::delete('/categories/{category}', [AssetCategoryController::class, 'destroy'])
        ->middleware('permission:CATEGORY_DELETE')->name('categories.destroy');

    Route::get('/locations', [LocationController::class, 'index'])
        ->middleware('permission:LOCATION_VIEW')->name('locations.index');
    Route::get('/locations/create', [LocationController::class, 'create'])
        ->middleware('permission:LOCATION_CREATE')->name('locations.create');
    Route::post('/locations', [LocationController::class, 'store'])
        ->middleware('permission:LOCATION_CREATE')->name('locations.store');
    Route::get('/locations/{location}/edit', [LocationController::class, 'edit'])
        ->middleware('permission:LOCATION_UPDATE')->name('locations.edit');
    Route::put('/locations/{location}', [LocationController::class, 'update'])
        ->middleware('permission:LOCATION_UPDATE')->name('locations.update');
    Route::delete('/locations/{location}', [LocationController::class, 'destroy'])
        ->middleware('permission:LOCATION_DELETE')->name('locations.destroy');

    Route::get('/qr', [AssetQrController::class, 'index'])
        ->middleware('permission:QR_VIEW')->name('qr.index');
    Route::post('/qr/{asset}/generate', [AssetQrController::class, 'generate'])
        ->middleware('permission:QR_GENERATE')->name('qr.generate');
    Route::post('/qr/{asset}/regenerate', [AssetQrController::class, 'regenerate'])
        ->middleware('permission:QR_REGENERATE')->name('qr.regenerate');
    Route::post('/qr/{asset}/revoke', [AssetQrController::class, 'revoke'])
        ->middleware('permission:QR_REVOKE')->name('qr.revoke');
    Route::get('/qr/scan/{token}', [AssetQrController::class, 'scan'])
        ->middleware('permission:QR_SCAN')->name('qr.scan');

    Route::get('/inspections', [AssetInspectionController::class, 'index'])
        ->middleware('permission:INSPECTION_VIEW')->name('inspections.index');
    Route::get('/inspections/create', [AssetInspectionController::class, 'create'])
        ->middleware('permission:INSPECTION_CREATE')->name('inspections.create');
    Route::post('/inspections', [AssetInspectionController::class, 'store'])
        ->middleware('permission:INSPECTION_CREATE')->name('inspections.store');

    Route::get('/inventories', [AssetInventoryController::class, 'index'])
        ->middleware('permission:ASSET_VIEW')->name('inventories.index');
    Route::get('/inventories/create', [AssetInventoryController::class, 'create'])
        ->middleware('permission:ASSET_CREATE')->name('inventories.create');
    Route::post('/inventories', [AssetInventoryController::class, 'store'])
        ->middleware('permission:ASSET_CREATE')->name('inventories.store');
    Route::get('/inventories/{inventory}', [AssetInventoryController::class, 'show'])
        ->middleware('permission:ASSET_VIEW')->name('inventories.show');
    Route::put('/inventories/{inventory}/items/{item}', [AssetInventoryController::class, 'updateItem'])
        ->middleware('permission:ASSETCHANGESTATUS')->name('inventories.items.update');
    Route::post('/inventories/{inventory}/discovered', [AssetInventoryController::class, 'addDiscovered'])
        ->middleware('permission:ASSET_CREATE')->name('inventories.discovered.store');
    Route::put('/inventories/{inventory}/complete', [AssetInventoryController::class, 'complete'])
        ->middleware('permission:ASSETCHANGESTATUS')->name('inventories.complete');

    Route::get('/maintenance', [MaintenanceController::class, 'index'])
        ->middleware('permission:MAINTENANCE_VIEW')->name('maintenance.index');
    Route::get('/maintenance/create', [MaintenanceController::class, 'create'])
        ->middleware('permission:MAINTENANCE_CREATE')->name('maintenance.create');
    Route::post('/maintenance', [MaintenanceController::class, 'store'])
        ->middleware('permission:MAINTENANCE_CREATE')->name('maintenance.store');
    Route::post('/maintenance/{maintenanceRequest}/assign', [MaintenanceController::class, 'assign'])
        ->middleware('permission:MAINTENANCE_ASSIGN')->name('maintenance.assign');
    Route::post('/maintenance/{maintenanceRequest}/start', [MaintenanceController::class, 'start'])
        ->middleware('permission:MAINTENANCE_START')->name('maintenance.start');
    Route::post('/maintenance/{maintenanceRequest}/complete', [MaintenanceController::class, 'complete'])
        ->middleware('permission:MAINTENANCE_COMPLETE')->name('maintenance.complete');

    Route::get('/borrowings', [BorrowingController::class, 'index'])
        ->middleware('permission:BORROWING_VIEW')->name('borrowings.index');
    Route::get('/borrowings/create', [BorrowingController::class, 'create'])
        ->middleware('permission:BORROWING_CREATE')->name('borrowings.create');
    Route::post('/borrowings', [BorrowingController::class, 'store'])
        ->middleware('permission:BORROWING_CREATE')->name('borrowings.store');
    Route::post('/borrowings/requests/{borrowingRequest}/approve', [BorrowingController::class, 'approve'])
        ->middleware('permission:BORROWING_APPROVE')->name('borrowings.approve');
    Route::post('/borrowings/requests/{borrowingRequest}/reject', [BorrowingController::class, 'reject'])
        ->middleware('permission:BORROWING_REJECT')->name('borrowings.reject');
    Route::post('/borrowings/requests/{borrowingRequest}/issue', [BorrowingController::class, 'issue'])
        ->middleware('permission:BORROWING_ISSUE')->name('borrowings.issue');
    Route::post('/borrowings/records/{borrowingRecord}/return', [BorrowingController::class, 'returnAsset'])
        ->middleware('permission:BORROWING_RETURN')->name('borrowings.return');

    Route::get('/users', [UserController::class, 'index'])
        ->middleware('permission:ACCOUNT_VIEW')->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])
        ->middleware('permission:ACCOUNT_CREATE&ACCOUNTASSIGNROLE')->name('users.create');
    Route::post('/users', [UserController::class, 'store'])
        ->middleware('permission:ACCOUNT_CREATE&ACCOUNTASSIGNROLE')->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])
        ->middleware('permission:ACCOUNT_UPDATE')->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])
        ->middleware('permission:ACCOUNT_UPDATE')->name('users.update');

    Route::get('/roles', [RoleController::class, 'index'])
        ->middleware('permission:ROLE_VIEW')->name('roles.index');
    Route::get('/roles/create', [RoleController::class, 'create'])
        ->middleware('permission:ROLE_CREATE&PERMISSION_ASSIGN')->name('roles.create');
    Route::post('/roles', [RoleController::class, 'store'])
        ->middleware('permission:ROLE_CREATE&PERMISSION_ASSIGN')->name('roles.store');
    Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])
        ->middleware('permission:ROLE_UPDATE')->name('roles.edit');
    Route::put('/roles/{role}', [RoleController::class, 'update'])
        ->middleware('permission:ROLE_UPDATE')->name('roles.update');

    Route::get('/notifications', [NotificationController::class, 'index'])
        ->middleware('permission:NOTIFICATION_VIEW')->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->middleware('permission:NOTIFICATION_VIEW')->name('notifications.readAll');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->middleware('permission:NOTIFICATION_VIEW')->name('notifications.read');

    Route::get('/history', [AssetHistoryController::class, 'index'])
        ->middleware('permission:HISTORY_VIEW')->name('history.index');
    Route::get('/audit', [AuditController::class, 'index'])
        ->middleware('permission:AUDITLOGVIEW')->name('audit.index');
    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware('permission:REPORTASSETVIEW')->name('reports.index');

    Route::get('/settings', [SystemSettingsController::class, 'index'])
        ->middleware('permission:SYSTEMSETTINGSVIEW')->name('settings.index');
    Route::post('/settings', [SystemSettingsController::class, 'store'])
        ->middleware('permission:SYSTEMSETTINGSUPDATE')->name('settings.store');
    Route::put('/settings/{setting}', [SystemSettingsController::class, 'update'])
        ->middleware('permission:SYSTEMSETTINGSUPDATE')->name('settings.update');

    // Additional SRS modules remain protected while their full workflows are completed.
    $pendingModules = [
    ];

    foreach ($pendingModules as $uri => [$label, $permission]) {
        Route::get('/'.$uri, function () use ($label) {
            return view('modules.pending', compact('label'));
        })->middleware('permission:'.$permission);
    }
});
