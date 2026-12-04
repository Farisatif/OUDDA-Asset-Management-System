@extends('layouts.app')

@section('title', 'لوحة التحكم | عُدّة')
@section('page-label', 'لوحة التحكم')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">نظرة عامة تشغيلية</div><h1 class="page-title">لوحة التحكم الرئيسية</h1><p class="page-subtitle">متابعة حالة الأصول والعمليات التشغيلية من مكان واحد.</p></div>
    <a href="{{ url('/assets/create') }}" class="btn btn-primary">＋ تسجيل أصل جديد</a>
</div>

<div class="stats-grid">
    <article class="stat-card" style="--accent:#315b8a"><span class="stat-symbol">▣</span><div class="stat-label">إجمالي الأصول المسجلة</div><div class="stat-value">{{ number_format($assetTotal) }}</div><div class="stat-foot">الأصول ضمن قاعدة البيانات</div></article>
    <article class="stat-card" style="--accent:#18866d"><span class="stat-symbol">✓</span><div class="stat-label">الأصول المتاحة</div><div class="stat-value">{{ number_format($assetAvailable) }}</div><div class="stat-foot">جاهزة للاستخدام أو الاستعارة</div></article>
    <article class="stat-card" style="--accent:#b7791f"><span class="stat-symbol">⇄</span><div class="stat-label">عمليات الاستعارة النشطة</div><div class="stat-value">{{ number_format($activeBorrowings) }}</div><div class="stat-foot">تشمل العمليات المتأخرة</div></article>
    <article class="stat-card" style="--accent:#bd4d54"><span class="stat-symbol">⚙</span><div class="stat-label">طلبات الصيانة المفتوحة</div><div class="stat-value">{{ number_format($openMaintenance) }}</div><div class="stat-foot">تحتاج متابعة أو معالجة</div></article>
</div>

<div class="dashboard-grid">
    <section class="card">
        <div class="panel-head"><div><h2 class="panel-title">حالة الأصول</h2><div class="panel-note">توزيع الأصول وفق الحالة التشغيلية المسجلة</div></div><a class="btn btn-outline" href="{{ url('/assets') }}">عرض السجل</a></div>
        @php
            $assetStates = [
                ['label' => 'متاحة', 'value' => $assetAvailable, 'color' => '#18866d'],
                ['label' => 'مستعارة', 'value' => $assetBorrowed, 'color' => '#b7791f'],
                ['label' => 'تحت الصيانة', 'value' => $assetMaintenance, 'color' => '#42678e'],
                ['label' => 'تالفة', 'value' => $assetDamaged, 'color' => '#bd4d54'],
            ];
        @endphp
        <div style="display:grid;gap:17px">
            @foreach($assetStates as $state)
                <div><div style="display:flex;justify-content:space-between;gap:12px;margin-bottom:7px;font-size:11px"><strong>{{ $state['label'] }}</strong><span style="color:var(--muted)">{{ number_format($state['value']) }}</span></div><div style="height:8px;background:#edf1f5;border-radius:10px;overflow:hidden"><div style="height:100%;width:{{ $assetTotal > 0 ? min(100, ($state['value'] / $assetTotal) * 100) : 0 }}%;background:{{ $state['color'] }};border-radius:10px"></div></div></div>
            @endforeach
        </div>
        <div style="border-top:1px solid var(--line);margin-top:20px;padding-top:16px;display:flex;gap:20px;flex-wrap:wrap;font-size:11px;color:var(--muted)"><span>طلبات استعارة بانتظار القرار: <strong style="color:var(--ink)">{{ number_format($pendingBorrowings) }}</strong></span><span>عمليات إرجاع متأخرة: <strong style="color:var(--danger)">{{ number_format($overdueBorrowings) }}</strong></span></div>
    </section>
    <section class="card">
        <div class="panel-head"><div><h2 class="panel-title">الوصول السريع</h2><div class="panel-note">المهام الأساسية في النظام</div></div></div>
        <div class="quick-grid">
            <a class="quick-link" href="{{ url('/assets') }}"><span class="quick-icon">▣</span><span><span class="quick-title">سجل الأصول</span><br><span class="quick-desc">بحث وتصفية وعرض</span></span></a>
            <a class="quick-link" href="{{ url('/borrowings') }}"><span class="quick-icon">⇄</span><span><span class="quick-title">الاستعارة</span><br><span class="quick-desc">الطلبات والإرجاع</span></span></a>
            <a class="quick-link" href="{{ url('/maintenance') }}"><span class="quick-icon">⚙</span><span><span class="quick-title">الصيانة</span><br><span class="quick-desc">الأعطال والإصلاح</span></span></a>
            <a class="quick-link" href="{{ url('/inventories') }}"><span class="quick-icon">▤</span><span><span class="quick-title">الجرد</span><br><span class="quick-desc">التحقق من الموجودات</span></span></a>
            <a class="quick-link" href="{{ url('/reports') }}"><span class="quick-icon">▥</span><span><span class="quick-title">التقارير</span><br><span class="quick-desc">المؤشرات والإحصائيات</span></span></a>
            <a class="quick-link" href="{{ url('/users') }}"><span class="quick-icon">♙</span><span><span class="quick-title">المستخدمون</span><br><span class="quick-desc">الحسابات والأدوار</span></span></a>
        </div>
    </section>
</div>

<section class="card" style="margin-top:18px">
    <div class="panel-head"><div><h2 class="panel-title">آخر الأنشطة المسجلة</h2><div class="panel-note">من سجل الأنشطة الفعلي في قاعدة البيانات</div></div><a class="btn btn-outline" href="{{ url('/audit') }}">سجل التدقيق</a></div>
    @forelse($recentActivities as $activity)
        <div class="activity-row"><span class="activity-mark">◷</span><div><div class="activity-text">{{ $activity->description ?: $activity->action }}</div><div class="activity-time">{{ $activity->created_at ? \Illuminate\Support\Carbon::parse($activity->created_at)->format('Y-m-d H:i') : '—' }}</div></div></div>
    @empty
        <div class="empty-state" style="padding:24px"><div class="empty-title">لا توجد أنشطة مسجلة بعد</div><p class="empty-copy">ستظهر هنا العمليات التي يتم توثيقها في سجل الأنشطة.</p></div>
    @endforelse
</section>
@endsection
