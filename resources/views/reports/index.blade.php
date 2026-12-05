@extends('layouts.app')

@section('title', 'التقارير والإحصائيات | عُدّة')
@section('page-label', 'التقارير والإحصائيات')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">المؤشرات التشغيلية</div><h1 class="page-title">التقارير والإحصائيات</h1><p class="page-subtitle">ملخصات مستخرجة مباشرة من سجلات الأصول والاستعارة والصيانة والجرد، بحسب صلاحيات الحساب.</p></div>
</div>
<div class="stats-grid">
    <div class="stat-card"><h3>{{ number_format($assetStats['total']) }}</h3><p>إجمالي الأصول المسجلة</p></div>
    <div class="stat-card"><h3>{{ number_format($assetStats['available']) }}</h3><p>متاحة</p></div>
    <div class="stat-card"><h3>{{ number_format($assetStats['borrowed']) }}</h3><p>مستعارة</p></div>
    <div class="stat-card"><h3>{{ number_format($assetStats['maintenance']) }}</h3><p>تحت الصيانة</p></div>
</div>
<div class="content-grid">
    <section class="card">
        <h2 class="panel-title">حالات الأصول</h2>
        <div style="display:grid;gap:12px;margin-top:15px">
            @foreach($assetStats['by_status'] as $status=>$count)
                <div>
                    <div style="display:flex;justify-content:space-between;font-size:12px"><strong>{{ $status }}</strong><span>{{ number_format($count) }}</span></div>
                    <div style="height:7px;background:#edf1f5;border-radius:20px;overflow:hidden;margin-top:5px"><div style="height:100%;width:{{ $assetStats['total'] ? min(100, ($count/$assetStats['total'])*100) : 0 }}%;background:#168b83;border-radius:20px"></div></div>
                </div>
            @endforeach
        </div>
    </section>
    @if($canBorrowingReport && $borrowingStats)
        <section class="card">
            <h2 class="panel-title">تقرير الاستعارة</h2>
            <div class="stats-grid" style="margin-top:12px">
                <div class="stat-card"><h3>{{ number_format($borrowingStats['pending']) }}</h3><p>بانتظار الاعتماد</p></div>
                <div class="stat-card"><h3>{{ number_format($borrowingStats['active']) }}</h3><p>نشطة</p></div>
                <div class="stat-card"><h3>{{ number_format($borrowingStats['overdue']) }}</h3><p>متأخرة</p></div>
                <div class="stat-card"><h3>{{ number_format($borrowingStats['returned']) }}</h3><p>تم إرجاعها</p></div>
            </div>
        </section>
    @endif
    @if($canMaintenanceReport && $maintenanceStats)
        <section class="card">
            <h2 class="panel-title">تقرير الصيانة</h2>
            <div class="stats-grid" style="margin-top:12px">
                <div class="stat-card"><h3>{{ number_format($maintenanceStats['open']) }}</h3><p>جديدة / مسندة</p></div>
                <div class="stat-card"><h3>{{ number_format($maintenanceStats['in_progress']) }}</h3><p>قيد التنفيذ</p></div>
                <div class="stat-card"><h3>{{ number_format($maintenanceStats['completed']) }}</h3><p>مكتملة</p></div>
            </div>
        </section>
    @endif
    <section class="card">
        <h2 class="panel-title">تقرير الجرد</h2>
        <div class="stats-grid" style="margin-top:12px">
            <div class="stat-card"><h3>{{ number_format($inventoryStats['in_progress']) }}</h3><p>قيد التنفيذ</p></div>
            <div class="stat-card"><h3>{{ number_format($inventoryStats['completed']) }}</h3><p>مكتملة</p></div>
            <div class="stat-card"><h3>{{ number_format($inventoryStats['missing']) }}</h3><p>عناصر مفقودة</p></div>
            <div class="stat-card"><h3>{{ number_format($inventoryStats['discovered']) }}</h3><p>أصول مكتشفة</p></div>
        </div>
    </section>
</div>
@endsection
