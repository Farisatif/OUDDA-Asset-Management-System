@extends('layouts.app')

@section('title', 'ملف الأصل | عُدّة')
@section('page-label', 'ملف الأصل')

@section('content')
@php
    $statusMap = ['available'=>['متاح','success'],'borrowed'=>['مستعار','warning'],'maintenance'=>['تحت الصيانة','info'],'damaged'=>['تالف','danger'],'retired'=>['خارج الخدمة','muted']];
    $status = $statusMap[$asset->status] ?? [$asset->status,'muted'];
@endphp
@if(session('success'))
    <div class="card" style="border-right:4px solid #168b83;margin-bottom:14px;color:#176b5e">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="card" style="border-right:4px solid #bd4d54;margin-bottom:14px;color:#a33c44">{{ session('error') }}</div>
@endif
<div class="page-heading">
    <div><div class="eyebrow">ملف الأصل الرقمي</div><h1 class="page-title">{{ $asset->name }}</h1><p class="page-subtitle">{{ $asset->asset_tag }} · {{ $asset->serial_number ?: 'لا يوجد رقم تسلسلي' }}</p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn btn-outline" href="{{ route('assets.index') }}">العودة للسجل</a>
        @if(auth()->user()->hasPermission('ASSET_UPDATE') && $asset->status !== 'retired')
            <a class="btn btn-primary" href="{{ route('assets.edit', $asset) }}">تعديل بيانات الأصل</a>
        @endif
    </div>
</div>


@if($asset->status === 'retired')
    <section class="card" style="margin-bottom:18px;border-right:4px solid #8c98a8">
        <h2 class="panel-title">بيانات إخراج الأصل من الخدمة</h2>
        <div class="form-grid" style="margin-top:13px">
            <div><div class="form-hint">سبب الإخراج</div><p style="margin:4px 0">{{ $asset->retirement_reason ?: 'غير مسجل' }}</p></div>
            <div><div class="form-hint">تاريخ الإخراج</div><p style="margin:4px 0">{{ $asset->retired_at?->format('Y-m-d H:i') ?? '—' }}</p></div>
            <div><div class="form-hint">المسؤول</div><p style="margin:4px 0">{{ $asset->retiredBy?->name ?? '—' }}</p></div>
        </div>
    </section>
@elseif(auth()->user()->hasPermission('ASSET_RETIRE'))
    <section class="card" style="margin-bottom:18px">
        <h2 class="panel-title">إخراج الأصل من الخدمة</h2>
        <p class="panel-note">إجراء نهائي مستقل يتطلب تسجيل السبب والمسؤول والتاريخ. لا يمكن تنفيذه إذا كان الأصل مستعاراً أو قيد الصيانة.</p>
        <form method="POST" action="{{ route('assets.retire', $asset) }}" style="margin-top:13px;display:grid;gap:10px;max-width:760px" onsubmit="return confirm('تأكيد إخراج هذا الأصل من الخدمة؟ لا يمكن التراجع عن هذا الإجراء من نموذج التعديل العادي.');">
            @csrf
            <label for="retirement_reason">سبب إخراج الأصل من الخدمة <span style="color:#bd4d54">*</span></label>
            <textarea class="form-control" id="retirement_reason" name="retirement_reason" rows="3" required minlength="5" maxlength="5000" placeholder="اكتب السبب المعتمد لإخراج الأصل من الخدمة"></textarea>
            @error('retirement_reason')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            <div><button class="btn btn-danger" type="submit">تأكيد إخراج الأصل</button></div>
        </form>
    </section>
@endif

<div class="dashboard-grid">
    <section class="card">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap">
            <div><div class="eyebrow">الحالة التشغيلية</div><span class="badge badge-{{ $status[1] }}">{{ $status[0] }}</span></div>
            <div style="text-align:left"><div class="panel-note">رقم الأصل</div><div style="font-size:22px;font-weight:900;color:#233953">{{ $asset->asset_tag }}</div></div>
        </div>
        <div style="height:1px;background:var(--line);margin:20px 0"></div>
        <h2 class="panel-title" style="margin-bottom:16px">البيانات الأساسية</h2>
        <div class="form-grid">
            @foreach([
                'التصنيف'=>$asset->category?->name,
                'الموقع الحالي'=>$asset->location?->name,
                'الشركة المصنعة'=>$asset->manufacturer,
                'الطراز'=>$asset->model,
                'الرقم التسلسلي'=>$asset->serial_number,
                'الحالة الفنية'=>$asset->condition_status,
                'الحالة الإدارية'=>$asset->administrative_status,
                'تاريخ الشراء'=>$asset->purchase_date?->format('Y-m-d'),
                'تكلفة الشراء'=>$asset->purchase_cost ? number_format((float)$asset->purchase_cost,2).' '.($asset->purchase_currency ?? '') : null,
                'تاريخ التسجيل'=>$asset->created_at?->format('Y-m-d H:i'),
            ] as $label=>$value)
                <div><div class="form-hint">{{ $label }}</div><div style="font-weight:700;color:#344a64;margin-top:4px">{{ $value ?: 'غير مسجل' }}</div></div>
            @endforeach
        </div>
        @if($asset->description)
            <div style="border-top:1px solid var(--line);margin-top:20px;padding-top:17px"><div class="form-hint">الوصف</div><p style="margin:5px 0 0;color:#44566e;line-height:1.9">{{ $asset->description }}</p></div>
        @endif
        @if($asset->notes)
            <div style="margin-top:14px;padding:13px;border-radius:10px;background:#f8f7f3;color:#6d6049"><strong style="font-size:11px">ملاحظات إدارية</strong><p style="margin:5px 0 0">{{ $asset->notes }}</p></div>
        @endif
    </section>
    <section class="card">
        <div class="panel-head"><div><h2 class="panel-title">ملخص السجل المرتبط</h2><div class="panel-note">السجلات المحفوظة لهذا الأصل</div></div></div>
        <div style="display:grid;gap:13px">
            @foreach([
                ['الفحوصات',$asset->inspections->count(),'inspections'],
                ['طلبات الاستعارة',$asset->borrowingRequests->count(),'borrowings'],
                ['طلبات الصيانة',$asset->maintenanceRequests->count(),'maintenance'],
                ['المرفقات',$asset->attachments->count(),null],
                ['أحداث دورة الحياة',$asset->history->count(),null],
            ] as [$label,$count,$url])
                <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:12px;border-bottom:1px solid #eef1f4"><span style="font-size:12px;color:#53647a">{{ $label }}</span><strong style="font-size:17px">{{ $count }}</strong></div>
            @endforeach
        </div>
        @if($asset->qr_code)
            <div style="margin-top:18px;padding:14px;background:#f7f9fb;border-radius:11px"><div class="form-hint">معرف QR المسجل</div><div style="font-size:12px;font-weight:800;word-break:break-all;margin-top:5px">{{ $asset->qr_code }}</div></div>
        @else
            <div style="margin-top:18px;padding:14px;background:#f7f9fb;border-radius:11px;color:var(--muted);font-size:11px">لا يوجد رمز QR مسجل لهذا الأصل حتى الآن.</div>
        @endif
    </section>
</div>

<section class="card" style="margin-top:18px">
    <div class="panel-head"><div><h2 class="panel-title">سجل دورة حياة الأصل</h2><div class="panel-note">الأحداث والتغييرات المسجلة زمنياً</div></div></div>
    @forelse($asset->history as $event)
        <div class="activity-row"><span class="activity-mark">◷</span><div><div class="activity-text">{{ $event->description ?: $event->event_type }}</div><div class="activity-time">{{ $event->event_at?->format('Y-m-d H:i') ?? 'تاريخ غير محدد' }}</div></div></div>
    @empty
        <div class="empty-state" style="padding:22px"><div class="empty-title">لا يوجد سجل تاريخي مسجل لهذا الأصل</div><p class="empty-copy">ستظهر هنا أحداث التسجيل والنقل والاستعارة والفحص والصيانة عند ربطها بسير العمل.</p></div>
    @endforelse
</section>

<section class="card" style="margin-top:18px">
    <div class="panel-head"><div><h2 class="panel-title">آخر الفحوصات</h2><div class="panel-note">نتائج الفحص والحالة الفنية</div></div></div>
    @forelse($asset->inspections as $inspection)
        <div class="activity-row"><span class="activity-mark">◉</span><div><div class="activity-text">{{ $inspection->inspection_type ?? 'فحص أصل' }} — {{ $inspection->condition_status ?? 'الحالة غير محددة' }}</div><div class="activity-time">{{ $inspection->inspected_at?->format('Y-m-d H:i') ?? '—' }} · {{ $inspection->notes }}</div></div></div>
    @empty
        <div class="empty-state" style="padding:22px"><div class="empty-title">لا توجد فحوصات مسجلة</div></div>
    @endforelse
</section>
@endsection
