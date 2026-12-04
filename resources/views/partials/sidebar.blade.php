<aside class="sidebar" id="appSidebar">
    <a class="brand" href="{{ url('/dashboard') }}">
        <span class="brand-mark">ع</span>
        <span><span class="brand-name">عُدّة</span><br><span class="brand-sub">OUDDA · ASSET MANAGEMENT</span></span>
    </a>
    @php($user = auth()->user())
    <nav class="side-scroll" aria-label="التنقل الرئيسي">
        @if($user->hasPermission('REPORTDASHBOARDVIEW'))
            <div class="nav-caption">مساحة العمل</div>
            <a class="nav-link {{ request()->is('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="nav-icon">▦</span>لوحة التحكم</a>
        @endif

        @if($user->hasPermission('ASSET_VIEW') || $user->hasPermission('CATEGORY_VIEW') || $user->hasPermission('LOCATION_VIEW') || $user->hasPermission('QR_VIEW'))
            <div class="nav-caption">إدارة الأصول</div>
            @if($user->hasPermission('ASSET_VIEW'))<a class="nav-link {{ request()->is('assets*') ? 'active' : '' }}" href="{{ route('assets.index') }}"><span class="nav-icon">▣</span>سجل الأصول</a>@endif
            @if($user->hasPermission('CATEGORY_VIEW'))<a class="nav-link {{ request()->is('categories*') ? 'active' : '' }}" href="{{ route('categories.index') }}"><span class="nav-icon">◫</span>التصنيفات</a>@endif
            @if($user->hasPermission('LOCATION_VIEW'))<a class="nav-link {{ request()->is('locations*') ? 'active' : '' }}" href="{{ route('locations.index') }}"><span class="nav-icon">⌖</span>المواقع والمستودعات</a>@endif
            @if($user->hasPermission('QR_VIEW'))<a class="nav-link {{ request()->is('qr*') ? 'active' : '' }}" href="{{ url('/qr') }}"><span class="nav-icon">▦</span>رموز QR</a>@endif
        @endif

        @if($user->hasPermission('BORROWING_VIEW') || $user->hasPermission('INSPECTION_VIEW') || $user->hasPermission('MAINTENANCE_VIEW') || $user->hasPermission('HISTORY_VIEW'))
            <div class="nav-caption">العمليات التشغيلية</div>
            @if($user->hasPermission('BORROWING_VIEW'))<a class="nav-link {{ request()->is('borrowings*') ? 'active' : '' }}" href="{{ url('/borrowings') }}"><span class="nav-icon">⇄</span>الاستعارة والإرجاع</a>@endif
            @if($user->hasPermission('INSPECTION_VIEW'))<a class="nav-link {{ request()->is('inspections*') ? 'active' : '' }}" href="{{ url('/inspections') }}"><span class="nav-icon">◉</span>الفحص والحالة</a>@endif
            @if($user->hasPermission('MAINTENANCE_VIEW'))<a class="nav-link {{ request()->is('maintenance*') ? 'active' : '' }}" href="{{ url('/maintenance') }}"><span class="nav-icon">⚙</span>الصيانة والأعطال</a>@endif
            @if($user->hasPermission('HISTORY_VIEW'))<a class="nav-link {{ request()->is('history*') ? 'active' : '' }}" href="{{ url('/history') }}"><span class="nav-icon">◷</span>سجل دورة الحياة</a>@endif
        @endif

        @if($user->hasPermission('ACCOUNT_VIEW') || $user->hasPermission('ROLE_VIEW') || $user->hasPermission('NOTIFICATION_VIEW') || $user->hasPermission('AUDITLOGVIEW') || $user->hasPermission('REPORTASSETVIEW') || $user->hasPermission('SYSTEMSETTINGSVIEW'))
            <div class="nav-caption">الإدارة والرقابة</div>
            @if($user->hasPermission('ACCOUNT_VIEW'))<a class="nav-link {{ request()->is('users*') ? 'active' : '' }}" href="{{ url('/users') }}"><span class="nav-icon">♙</span>المستخدمون</a>@endif
            @if($user->hasPermission('ROLE_VIEW'))<a class="nav-link {{ request()->is('roles*') ? 'active' : '' }}" href="{{ url('/roles') }}"><span class="nav-icon">♧</span>الأدوار والصلاحيات</a>@endif
            @if($user->hasPermission('NOTIFICATION_VIEW'))<a class="nav-link {{ request()->is('notifications*') ? 'active' : '' }}" href="{{ url('/notifications') }}"><span class="nav-icon">♧</span>الإشعارات</a>@endif
            @if($user->hasPermission('AUDITLOGVIEW'))<a class="nav-link {{ request()->is('audit*') ? 'active' : '' }}" href="{{ url('/audit') }}"><span class="nav-icon">◎</span>سجل التدقيق</a>@endif
            @if($user->hasPermission('REPORTASSETVIEW'))<a class="nav-link {{ request()->is('reports*') ? 'active' : '' }}" href="{{ url('/reports') }}"><span class="nav-icon">▥</span>التقارير والإحصائيات</a>@endif
            @if($user->hasPermission('SYSTEMSETTINGSVIEW'))<a class="nav-link {{ request()->is('settings*') ? 'active' : '' }}" href="{{ url('/settings') }}"><span class="nav-icon">⚙</span>إعدادات النظام</a>@endif
        @endif

        @if($user->hasPermission('ASSET_VIEW'))
            <div class="nav-caption">أدوات إضافية</div>
            @if($user->hasPermission('ASSET_VIEW'))<a class="nav-link {{ request()->is('inventories*') ? 'active' : '' }}" href="{{ url('/inventories') }}"><span class="nav-icon">▤</span>الجرد والتحقق</a>@endif
        @endif
    </nav>
    <div class="side-foot">منصة إدارة دورة حياة الأصول<br><span style="color:#d2b77f">الإصدار الأول · OUDDA</span></div>
</aside>
