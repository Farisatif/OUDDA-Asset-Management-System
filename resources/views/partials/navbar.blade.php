<header class="topbar">
    <div class="topbar-start">
        <button class="icon-btn mobile-menu" type="button" aria-label="فتح القائمة" onclick="toggleSidebar()">☰</button>
        <div class="crumb"><span>عُدّة</span><span style="padding:0 7px;color:#c0c8d2">/</span><strong>@yield('page-label','مساحة العمل')</strong></div>
    </div>
    <div class="topbar-end">
        <form action="{{ url('/assets') }}" method="GET" role="search">
            <input class="top-search" type="search" name="search" value="{{ request('search') }}" placeholder="ابحث عن أصل أو رقم تعريفي...">
        </form>
        <a class="icon-btn" href="{{ url('/notifications') }}" aria-label="الإشعارات">♧<span class="notification-dot"></span></a>
        <div class="user-menu">
            <div class="avatar">{{ auth()->check() ? mb_substr(auth()->user()->name,0,1) : 'ع' }}</div>
            <div><div class="user-name">{{ auth()->check() ? auth()->user()->name : 'جلسة العرض' }}</div><div class="user-role">{{ auth()->check() ? 'حساب مستخدم' : 'لم يتم إعداد تسجيل الدخول بعد' }}</div></div>
        </div>
    </div>
</header>
