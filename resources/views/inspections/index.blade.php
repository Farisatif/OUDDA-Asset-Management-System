@extends('layouts.app')

@section('title', 'سجلات الفحص | عُدّة')
@section('page-label', 'سجلات الفحص')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">تقييم حالة الأصول</div><h1 class="page-title">سجلات الفحص</h1><p class="page-subtitle">مراجعة عمليات الفحص الدورية وفحوصات التلف ونتائج الحالة الفنية للأصول.</p></div>
    @if(auth()->user()->hasPermission('INSPECTION_CREATE'))<a class="btn btn-primary" href="{{ route('inspections.create') }}">＋ تسجيل فحص</a>@endif
</div>
@if(session('success'))<div class="card" style="border-right:4px solid #168b83;margin-bottom:14px;color:#176b5e">{{ session('success') }}</div>@endif
<section class="card">
    <form method="GET" action="{{ route('inspections.index') }}" class="toolbar">
        <div class="toolbar-filters">
            <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="اسم الأصل أو رمزه أو رقمه التسلسلي">
            <select class="form-control" name="inspection_type">
                <option value="">كل أنواع الفحص</option>
                <option value="routine" @selected(request('inspection_type') === 'routine')>فحص دوري</option>
                <option value="damage" @selected(request('inspection_type') === 'damage')>فحص تلف</option>
                <option value="checkout" @selected(request('inspection_type') === 'checkout')>قبل التسليم</option>
                <option value="return" @selected(request('inspection_type') === 'return')>عند الإرجاع</option>
            </select>
            <select class="form-control" name="condition_status">
                <option value="">كل الحالات الفنية</option>
                @foreach(['excellent'=>'ممتاز','good'=>'جيد','fair'=>'متوسط','poor'=>'ضعيف','damaged'=>'تالف'] as $key=>$label)
                    <option value="{{ $key }}" @selected(request('condition_status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div style="display:flex;gap:7px"><button class="btn" type="submit">بحث</button><a class="btn btn-outline" href="{{ route('inspections.index') }}">إعادة ضبط</a></div>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>الأصل</th><th>نوع الفحص</th><th>الحالة الفنية</th><th>الفاحص</th><th>التاريخ والوقت</th><th>الملاحظات</th><th>الارتباط</th></tr></thead>
            <tbody>
            @forelse($inspections as $inspection)
                @php($types = ['routine'=>'فحص دوري','damage'=>'فحص تلف','checkout'=>'فحص قبل التسليم','return'=>'فحص عند الإرجاع'])
                @php($conditions = ['excellent'=>'ممتاز','good'=>'جيد','fair'=>'متوسط','poor'=>'ضعيف','damaged'=>'تالف'])
                <tr>
                    <td><div class="table-primary">{{ $inspection->asset?->name ?? 'أصل غير متاح' }}</div><div class="table-secondary">{{ $inspection->asset?->asset_tag ?? '—' }}</div></td>
                    <td>{{ $types[$inspection->inspection_type] ?? $inspection->inspection_type }}</td>
                    <td><span class="badge badge-{{ $inspection->condition_status === 'damaged' ? 'danger' : 'info' }}">{{ $conditions[$inspection->condition_status] ?? $inspection->condition_status }}</span></td>
                    <td>{{ $inspection->inspector?->name ?? '—' }}</td>
                    <td>{{ $inspection->inspected_at?->format('Y-m-d H:i') ?? '—' }}</td>
                    <td>{{ $inspection->notes ?: '—' }}</td>
                    <td>{{ $inspection->inventory_item_id ? 'جرد' : ($inspection->borrowing_record_id ? 'استعارة / إرجاع' : 'فحص مستقل') }}</td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state"><div class="empty-icon">◉</div><div class="empty-title">لا توجد فحوصات مسجلة</div><p class="empty-copy">سجل فحصاً دورياً أو فحص تلف ليظهر هنا ضمن السجل التاريخي للأصل.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding-top:17px">{{ $inspections->links() }}</div>
</section>
@endsection
