<aside class="sidebar" id="appSidebar">
    <a class="brand" href="{{ url('/dashboard') }}">
        <span class="brand-mark">ع</span>
        <span><span class="brand-name">عُدّة</span><br><span class="brand-sub">OUDDA · ASSET MANAGEMENT</span></span>
    </a>
    <nav class="side-scroll" aria-label="التنقل الرئيسي">
        <div class="nav-caption">مساحة العمل</div>
        <a class="nav-link {{ request()->is('dashboard') ? 'active' : '' }}" href="{{ url('/dashboard') }}"><span class="nav-icon">▦</span>لوحة التحكم</a>
        <div class="nav-caption">إدارة الأصول</div>
        <a class="nav-link {{ request()->is('assets*') ? 'active' : '' }}" href="{{ url('/assets') }}"><span class="nav-icon">▣</span>سجل الأصول</a>
        <a class="nav-link {{ request()->is('categories*') ? 'active' : '' }}" href="{{ url('/categories') }}"><span class="nav-icon">◫</span>التصنيفات</a>
        <a class="nav-link {{ request()->is('locations*') ? 'active' : '' }}" href="{{ url('/locations') }}"><span class="nav-icon">⌖</span>المواقع والمستودعات</a>
        <a class="nav-link {{ request()->is('inventories*') ? 'active' : '' }}" href="{{ url('/inventories') }}"><span class="nav-icon">▤</span>الجرد والتحقق</a>
        <a class="nav-link {{ request()->is('qr*') ? 'active' : '' }}" href="{{ url('/qr') }}"><span class="nav-icon">▦</span>رموز QR</a>
        <div class="nav-caption">العمليات التشغيلية</div>
        <a class="nav-link {{ request()->is('borrowings*') ? 'active' : '' }}" href="{{ url('/borrowings') }}"><span class="nav-icon">⇄</span>الاستعارة والإرجاع</a>
        <a class="nav-link {{ request()->is('inspections*') ? 'active' : '' }}" href="{{ url('/inspections') }}"><span class="nav-icon">◉</span>الفحص والحالة</a>
        <a class="nav-link {{ request()->is('maintenance*') ? 'active' : '' }}" href="{{ url('/maintenance') }}"><span class="nav-icon">⚙</span>الصيانة والأعطال</a>
        <a class="nav-link {{ request()->is('history*') ? 'active' : '' }}" href="{{ url('/history') }}"><span class="nav-icon">◷</span>سجل دورة الحياة</a>
        <div class="nav-caption">الإدارة والرقابة</div>
        <a class="nav-link {{ request()->is('users*') ? 'active' : '' }}" href="{{ url('/users') }}"><span class="nav-icon">♙</span>المستخدمون</a>
        <a class="nav-link {{ request()->is('roles*') ? 'active' : '' }}" href="{{ url('/roles') }}"><span class="nav-icon">♧</span>الأدوار والصلاحيات</a>
        <a class="nav-link {{ request()->is('notifications*') ? 'active' : '' }}" href="{{ url('/notifications') }}"><span class="nav-icon">♧</span>الإشعارات</a>
        <a class="nav-link {{ request()->is('audit*') ? 'active' : '' }}" href="{{ url('/audit') }}"><span class="nav-icon">◎</span>سجل التدقيق</a>
        <a class="nav-link {{ request()->is('reports*') ? 'active' : '' }}" href="{{ url('/reports') }}"><span class="nav-icon">▥</span>التقارير والإحصائيات</a>
        <a class="nav-link {{ request()->is('settings*') ? 'active' : '' }}" href="{{ url('/settings') }}"><span class="nav-icon">⚙</span>إعدادات النظام</a>
    </nav>
    <div class="side-foot">منصة إدارة دورة حياة الأصول<br><span style="color:#d2b77f">الإصدار الأول · OUDDA</span></div>
</aside>
