@extends('layouts.app')

@section('title', 'تفاصيل الجرد | عُدّة')
@section('page-label', 'تفاصيل عملية الجرد')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">INV-{{ str_pad((string)$inventory->id, 5, '0', STR_PAD_LEFT) }} · {{ $inventory->location?->name }}</div><h1 class="page-title">{{ $inventory->name }}</h1><p class="page-subtitle">المسؤول: {{ $inventory->responsibleUser?->name ?? '—' }} · بدأ في {{ $inventory->started_at?->format('Y-m-d H:i') ?? '—' }}</p></div>
    <a class="btn btn-outline" href="{{ route('inventories.index') }}">العودة للجرد</a>
</div>
@if(session('success'))<div class="card" style="border-right:4px solid #168b83;margin-bottom:14px;color:#176b5e">{{ session('success') }}</div>@endif
@if(session('error'))<div class="card" style="border-right:4px solid #bd4d54;margin-bottom:14px;color:#a33c44">{{ session('error') }}</div>@endif
@if($errors->any())<div class="card" style="border-right:4px solid #bd4d54;margin-bottom:14px;color:#a33c44">{{ $errors->first() }}</div>@endif

<div class="stats-grid">
    <div class="stat-card"><h3>{{ number_format($stats['expected']) }}</h3><p>إجمالي العناصر</p></div>
    <div class="stat-card"><h3>{{ number_format($stats['found']) }}</h3><p>تم العثور عليه</p></div>
    <div class="stat-card"><h3>{{ number_format($stats['missing']) }}</h3><p>غير موجود</p></div>
    <div class="stat-card"><h3>{{ number_format($stats['discovered']) }}</h3><p>أصول مكتشفة غير مسجلة</p></div>
</div>

<section class="card">
    <div class="panel-head"><div><h2 class="panel-title">قائمة التحقق الميداني</h2><div class="panel-note">{{ number_format($stats['pending']) }} عنصر لم تُحدد نتيجته بعد</div></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>الأصل المتوقع / المكتشف</th><th>رمز الأصل</th><th>نتيجة الجرد</th><th>ملاحظات</th><th>وقت التحقق</th><th>إجراء التحقق</th></tr></thead>
            <tbody>
            @forelse($items as $item)
                <tr>
                    <td>
                        <div class="table-primary">{{ $item->asset?->name ?? $item->discovered_asset_description ?? 'أصل غير معروف' }}</div>
                        @if($item->status === 'discovered')<div class="table-secondary">مكتشف خارج السجل</div>@endif
                    </td>
                    <td>{{ $item->asset?->asset_tag ?? '—' }}</td>
                    <td>
                        @php($itemStates = ['expected'=>['بانتظار التحقق','warning'],'found'=>['تم العثور عليه','success'],'missing'=>['غير موجود','danger'],'discovered'=>['مكتشف غير مسجل','info']])
                        @php($state = $itemStates[$item->status] ?? [$item->status,'muted'])
                        <span class="badge badge-{{ $state[1] }}">{{ $state[0] }}</span>
                    </td>
                    <td>{{ $item->notes ?: '—' }}</td>
                    <td>{{ $item->checked_at?->format('Y-m-d H:i') ?? '—' }}</td>
                    <td>
                        @if($inventory->status === 'in_progress' && $item->status !== 'discovered' && auth()->user()->hasPermission('ASSETCHANGESTATUS'))
                            <form method="POST" action="{{ route('inventories.items.update', [$inventory, $item]) }}" style="display:grid;gap:6px;min-width:190px">
                                @csrf @method('PUT')
                                <select class="form-control" name="status" required>
                                    <option value="found" @selected($item->status === 'found')>تم العثور عليه</option>
                                    <option value="missing" @selected($item->status === 'missing')>غير موجود</option>
                                </select>
                                @if($item->asset)
                                    <select class="form-control" name="condition_status">
                                        <option value="">بدون تحديث الحالة الفنية</option>
                                        @foreach(['excellent'=>'ممتاز','good'=>'جيد','fair'=>'متوسط','poor'=>'ضعيف','damaged'=>'تالف'] as $key=>$label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                <input class="form-control" name="notes" value="{{ $item->notes }}" placeholder="ملاحظات">
                                <button class="btn btn-outline" type="submit">حفظ التحقق</button>
                            </form>
                        @else
                            <span class="table-secondary">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><div class="empty-title">لا توجد عناصر في الجولة</div></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding-top:17px">{{ $items->links() }}</div>
</section>

@if($inventory->status === 'in_progress' && auth()->user()->hasPermission('ASSET_CREATE'))
    <section class="card" style="margin-top:18px">
        <h2 class="panel-title">تسجيل أصل مكتشف غير مسجل</h2>
        <p class="panel-note">استخدم هذا القسم عندما يعثر الفريق على أصل غير موجود في سجل الموقع. هذا لا ينشئ أصلاً رسمياً تلقائياً.</p>
        <form method="POST" action="{{ route('inventories.discovered.store', $inventory) }}" style="display:grid;gap:10px;margin-top:14px;max-width:760px">
            @csrf
            <label>وصف الأصل المكتشف <span style="color:#bd4d54">*</span></label>
            <textarea class="form-control" name="discovered_asset_description" rows="3" required minlength="3" maxlength="10000"></textarea>
            <label>ملاحظات</label>
            <textarea class="form-control" name="notes" rows="2" maxlength="5000"></textarea>
            <button class="btn btn-outline" type="submit">إضافة إلى نتائج الجرد</button>
        </form>
    </section>
@endif

@if($inventory->status === 'in_progress' && auth()->user()->hasPermission('ASSETCHANGESTATUS'))
    <section class="card" style="margin-top:18px">
        <h2 class="panel-title">إغلاق عملية الجرد</h2>
        <p class="panel-note">يجب تحديد نتيجة كل أصل متوقع قبل الإغلاق. ستُحفظ أعداد الموجود والمفقود والمكتشف ضمن نتائج العملية.</p>
        <form method="POST" action="{{ route('inventories.complete', $inventory) }}" style="display:grid;gap:10px;max-width:760px;margin-top:12px">
            @csrf @method('PUT')
            <label>ملخص ونتائج الجرد</label>
            <textarea class="form-control" name="results" rows="3" maxlength="10000">{{ old('results') }}</textarea>
            <button class="btn btn-primary" type="submit">إكمال الجرد</button>
        </form>
    </section>
@else
    <section class="card" style="margin-top:18px">
        <h2 class="panel-title">نتائج عملية الجرد</h2>
        <div class="panel-note">الحالة: {{ $inventory->status === 'completed' ? 'مكتمل' : $inventory->status }} · تاريخ الإكمال: {{ $inventory->completed_at?->format('Y-m-d H:i') ?? '—' }}</div>
        <p style="margin-top:10px;white-space:pre-wrap">{{ is_array($inventory->results) ? json_encode($inventory->results, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) : $inventory->results }}</p>
    </section>
@endif
@endsection
