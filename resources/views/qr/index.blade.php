@extends('layouts.app')

@section('title', 'رموز QR | عُدّة')
@section('page-label', 'رموز QR')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">التعريف الرقمي للأصول</div><h1 class="page-title">رموز QR للأصول</h1><p class="page-subtitle">أنشئ رمزاً فريداً لكل أصل، واطبعه أو أعد إصداره أو ألغِه. الرمز لا يكشف بيانات الأصل إلا بعد تسجيل الدخول وامتلاك صلاحية المسح.</p></div>
    <button class="btn btn-outline" type="button" onclick="window.print()">طباعة الصفحة</button>
</div>
@if(session('success'))<div class="card" style="border-right:4px solid #168b83;margin-bottom:14px;color:#176b5e">{{ session('success') }}</div>@endif
@if(session('error'))<div class="card" style="border-right:4px solid #bd4d54;margin-bottom:14px;color:#a33c44">{{ session('error') }}</div>@endif

<section class="card">
    <form method="GET" action="{{ route('qr.index') }}" class="toolbar">
        <div class="toolbar-filters">
            <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="اسم الأصل أو الرمز التعريفي أو التسلسلي">
            <select class="form-control" name="qr_status">
                <option value="">كل الأصول</option>
                <option value="generated" @selected(request('qr_status') === 'generated')>لديها رمز QR</option>
                <option value="missing" @selected(request('qr_status') === 'missing')>بدون رمز QR</option>
            </select>
        </div>
        <div style="display:flex;gap:7px"><button class="btn" type="submit">بحث</button><a class="btn btn-outline" href="{{ route('qr.index') }}">إعادة ضبط</a></div>
    </form>
    <div class="panel-head"><div><h2 class="panel-title">سجل الرموز</h2><div class="panel-note">{{ number_format($assets->total()) }} أصل</div></div></div>
    <div style="display:grid;gap:14px">
        @forelse($assets as $asset)
            <article class="qr-card" style="display:grid;grid-template-columns:minmax(0,1fr) 180px;gap:16px;align-items:center;padding:16px;border:1px solid var(--line);border-radius:14px">
                <div>
                    <div class="eyebrow">{{ $asset->asset_tag }}</div>
                    <h3 style="margin:6px 0;color:#223954">{{ $asset->name }}</h3>
                    <div class="panel-note">التصنيف: {{ $asset->category?->name ?? '—' }} · الموقع: {{ $asset->location?->name ?? 'غير محدد' }}</div>
                    <div style="margin-top:10px">
                        @if($asset->qr_code)
                            <span class="badge badge-success">رمز نشط</span>
                            <a href="{{ route('qr.scan', $asset->qr_code) }}" class="table-secondary" style="margin-right:8px">فتح صفحة المسح</a>
                        @else
                            <span class="badge badge-muted">لم ينشأ رمز</span>
                        @endif
                    </div>
                    <div class="qr-actions" style="display:flex;gap:7px;flex-wrap:wrap;margin-top:14px">
                        @if(!$asset->qr_code && auth()->user()->hasPermission('QR_GENERATE'))
                            <form method="POST" action="{{ route('qr.generate', $asset) }}">@csrf<button class="btn btn-primary" type="submit">إنشاء QR</button></form>
                        @elseif($asset->qr_code)
                            @if(auth()->user()->hasPermission('QR_REGENERATE'))
                                <form method="POST" action="{{ route('qr.regenerate', $asset) }}" onsubmit="return confirm('سيتم إبطال الرمز السابق. هل تريد إصدار رمز جديد؟');">@csrf<button class="btn btn-outline" type="submit">إعادة الإصدار</button></form>
                            @endif
                            @if(auth()->user()->hasPermission('QR_REVOKE'))
                                <form method="POST" action="{{ route('qr.revoke', $asset) }}" onsubmit="return confirm('سيتم إلغاء الرمز الحالي. هل تريد المتابعة؟');">@csrf<button class="btn btn-outline" style="color:#a33c44" type="submit">إلغاء الرمز</button></form>
                            @endif
                        @endif
                    </div>
                </div>
                <div style="display:grid;justify-items:center;gap:7px">
                    @if($asset->qr_code)
                        <div class="qr-image" id="qr-{{ $asset->id }}" data-qr-url="{{ route('qr.scan', $asset->qr_code) }}" style="width:160px;height:160px;background:#fff;padding:5px;border:1px solid #edf0f3;border-radius:8px"></div>
                        <small class="table-secondary">امسح الرمز لفتح ملف الأصل</small>
                    @else
                        <div style="width:160px;height:160px;display:grid;place-items:center;background:#f7f9fb;border:1px dashed var(--line);border-radius:8px;color:#8b98a8;font-size:12px">لا يوجد QR</div>
                    @endif
                </div>
            </article>
        @empty
            <div class="empty-state"><div class="empty-icon">▦</div><div class="empty-title">لا توجد أصول مطابقة</div><p class="empty-copy">سجّل الأصول أولاً ثم أنشئ رموز QR الخاصة بها.</p></div>
        @endforelse
    </div>
    <div style="padding-top:17px">{{ $assets->links() }}</div>
</section>

<style>
@media(max-width:650px){.qr-card{grid-template-columns:1fr!important}.qr-card .qr-image{margin:auto}}
@media print{.sidebar,.topbar,.page-heading button,.toolbar,.qr-actions,.qr-actions form,.pagination,.side-foot{display:none!important}.app-main,.main-content{margin:0!important;padding:0!important}.qr-card{break-inside:avoid;border:1px solid #999!important}body{background:#fff!important}}
</style>
<script src="{{ asset('vendor/qrcodejs/qrcode.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.qr-image[data-qr-url]').forEach(function (node) {
        if (typeof QRCode === 'undefined') {
            node.textContent = 'تعذر تحميل مكتبة QR المحلية';
            return;
        }
        new QRCode(node, {
            text: node.dataset.qrUrl,
            width: 148,
            height: 148,
            colorDark: '#14243a',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });
    });
});
</script>
@endsection
