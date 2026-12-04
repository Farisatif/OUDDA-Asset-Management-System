<header class="topbar">
    <div class="topbar-start">
        <button class="icon-btn mobile-menu" type="button" aria-label="فتح القائمة" onclick="toggleSidebar()">☰</button>
        <div class="crumb"><span>عُدّة</span><span style="padding:0 7px;color:#c0c8d2">/</span><strong>@yield('page-label','مساحة العمل')</strong></div>
    </div>
    <div class="topbar-end">
        <form action="{{ route('assets.index') }}" method="GET" role="search">
            <input class="top-search" type="search" name="search" value="{{ request('search') }}" placeholder="ابحث عن أصل أو رقم تعريفي...">
        </form>
        @if(auth()->user()->hasPermission('NOTIFICATION_VIEW'))
            <a class="icon-btn" href="{{ url('/notifications') }}" aria-label="الإشعارات">♧</a>
        @endif
        <div class="user-menu">
            <div class="avatar">{{ mb_substr(auth()->user()->name,0,1) }}</div>
            <div>
                <div class="user-name">{{ auth()->user()->name }}</div>
                <div class="user-role">{{ auth()->user()->roles()->pluck('name')->join('، ') ?: auth()->user()->role?->name ?: 'مستخدم' }}</div>
            </div>
        </div>
        <a class="icon-btn" href="{{ route('password.edit') }}" title="تغيير كلمة المرور" aria-label="تغيير كلمة المرور">⌘</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="icon-btn" type="submit" title="تسجيل الخروج" aria-label="تسجيل الخروج">↪</button>
        </form>
    </div>
</header>
