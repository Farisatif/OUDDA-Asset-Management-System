@extends('layouts.app')

@section('title', 'الإشعارات والتنبيهات | عُدّة')
@section('page-label', 'الإشعارات')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">متابعة الأحداث المهمة</div><h1 class="page-title">الإشعارات والتنبيهات</h1><p class="page-subtitle">إشعارات حسابك المرتبطة بطلبات الاستعارة والصيانة وتغيرات النظام.</p></div>
    @if($unreadCount > 0)
        <form method="POST" action="{{ route('notifications.readAll') }}">@csrf<button class="btn btn-outline" type="submit">تحديد الكل كمقروء</button></form>
    @endif
</div>
@if(session('success'))<div class="card" style="border-right:4px solid #168b83;margin-bottom:14px;color:#176b5e">{{ session('success') }}</div>@endif
<section class="card">
    <div class="panel-head"><div><h2 class="panel-title">صندوق الإشعارات</h2><div class="panel-note">{{ number_format($unreadCount) }} غير مقروء</div></div></div>
    <div style="display:grid;gap:10px">
        @forelse($notifications as $notification)
            <article style="padding:15px;border:1px solid var(--line);border-radius:12px;background:{{ $notification->read_at ? 'transparent' : '#f5faf9' }}">
                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start">
                    <div style="flex:1;min-width:220px">
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                            <strong style="color:#223954">{{ $notification->title }}</strong>
                            @if(!$notification->read_at)<span class="badge badge-info">جديد</span>@endif
                            @if($notification->type)<span class="badge badge-muted">{{ $notification->type }}</span>@endif
                        </div>
                        <p style="font-size:12px;line-height:1.8;margin:8px 0;color:#596a7e">{{ $notification->message }}</p>
                        <div class="panel-note">{{ $notification->created_at?->format('Y-m-d H:i') }}</div>
                    </div>
                    @if(!$notification->read_at)
                        <form method="POST" action="{{ route('notifications.read', $notification) }}">@csrf<button class="btn btn-outline" type="submit">تحديد كمقروء</button></form>
                    @endif
                </div>
            </article>
        @empty
            <div class="empty-state"><div class="empty-icon">♧</div><div class="empty-title">لا توجد إشعارات</div><p class="empty-copy">ستظهر هنا التنبيهات المرتبطة بعملياتك عند حدوثها.</p></div>
        @endforelse
    </div>
    <div style="padding-top:17px">{{ $notifications->links() }}</div>
</section>
@endsection
