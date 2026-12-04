<header class="topbar">
    <div class="topbar-start">
        <button class="icon-btn mobile-menu" type="button" aria-label="فتح القائمة" onclick="toggleSidebar()">☰</button>
        <div class="crumb"><span>عُدّة</span><span style="padding:0 7px;color:#c0c8d2">/</span><strong>@yield('page-label','مساحة العمل')</strong></div>
    </div>
    <div class="topbar-end">
        @if(auth()->user()->hasPermission('ASSET_VIEW'))
            <form action="{{ route('assets.index') }}" method="GET" role="search">
                <input class="top-search" type="search" name="search" value="{{ request('search') }}" placeholder="ابحث عن أصل أو رقم تعريفي...">
            </form>
        @endif
        @if(auth()->user()->hasPermission('NOTIFICATION_VIEW'))
            @php($unreadNotifications = \\App\\Models\\SystemNotification::where('user_id', auth()->id())->whereNull('read_at')->count())
            <a class="icon-btn" href="{{ route('notifications.index') }}" aria-label="الإشعارات" style="position:relative">
                ♧
                @if($unreadNotifications > 0)<span style="position:absolute;top:0;left:0;background:#bd4d54;color:white;border-radius:10px;font-size:9px;min-width:15px;padding:1px 4px">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>@endif
            </a>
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
