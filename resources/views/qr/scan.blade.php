@extends('layouts.app')

@section('title', 'ملف الأصل عبر QR | عُدّة')
@section('page-label', 'نتيجة مسح QR')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">رمز أصل موثّق</div><h1 class="page-title">تم التعرف على الأصل</h1><p class="page-subtitle">المعلومات التالية من سجل الأصول بعد التحقق من الرمز والصلاحيات.</p></div>
    <a class="btn btn-outline" href="{{ route('qr.index') }}">إدارة رموز QR</a>
</div>
<section class="card" style="max-width:850px">
    <div class="eyebrow">{{ $asset->asset_tag }}</div>
    <h2 style="font-size:22px;margin:8px 0">{{ $asset->name }}</h2>
    <div class="form-grid" style="margin-top:17px">
        <div><label>التصنيف</label><p>{{ $asset->category?->name ?? '—' }}</p></div>
        <div><label>الموقع</label><p>{{ $asset->location?->name ?? 'غير محدد' }}</p></div>
        <div><label>الشركة المصنعة</label><p>{{ $asset->manufacturer ?: '—' }}</p></div>
        <div><label>الطراز</label><p>{{ $asset->model ?: '—' }}</p></div>
        <div><label>الحالة التشغيلية</label><p>{{ $asset->status }}</p></div>
        <div><label>الحالة الفنية</label><p>{{ $asset->condition_status }}</p></div>
        <div><label>الرقم التسلسلي</label><p>{{ $asset->serial_number ?: '—' }}</p></div>
        <div><label>تاريخ الشراء</label><p>{{ $asset->purchase_date?->format('Y-m-d') ?? '—' }}</p></div>
    </div>
    @if(auth()->user()->hasPermission('ASSET_VIEW'))
        <div style="margin-top:20px"><a class="btn btn-primary" href="{{ route('assets.show', $asset) }}">فتح ملف الأصل الكامل</a></div>
    @endif
</section>
@endsection
