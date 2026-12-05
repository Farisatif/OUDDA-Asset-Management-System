@extends('layouts.app')

@section('title', 'الاستعارة والإرجاع | عُدّة')
@section('page-label', 'الاستعارة والإرجاع')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">العمليات التشغيلية</div><h1 class="page-title">الاستعارة والإرجاع</h1><p class="page-subtitle">متابعة الطلبات والاعتمادات والتسليم والإرجاع وسجل الفحص المرتبط بها.</p></div>
    @if(auth()->user()->hasPermission('BORROWING_CREATE'))<a class="btn btn-primary" href="{{ route('borrowings.create') }}">＋ طلب استعارة</a>@endif
</div>
@if(session('success'))<div class="card" style="border-right:4px solid #168b83;margin-bottom:14px;color:#176b5e">{{ session('success') }}</div>@endif
@if(session('error'))<div class="card" style="border-right:4px solid #bd4d54;margin-bottom:14px;color:#a33c44">{{ session('error') }}</div>@endif
@if($errors->any())<div class="card" style="border-right:4px solid #bd4d54;margin-bottom:14px;color:#a33c44">{{ $errors->first() }}</div>@endif

<div class="stats-grid">
    <div class="stat-card"><h3>{{ number_format($stats['pending']) }}</h3><p>طلبات بانتظار الاعتماد</p></div>
    <div class="stat-card"><h3>{{ number_format($stats['approved']) }}</h3><p>طلبات معتمدة لم تسلّم</p></div>
    <div class="stat-card"><h3>{{ number_format($stats['active']) }}</h3><p>عمليات استعارة نشطة</p></div>
    <div class="stat-card"><h3>{{ number_format($stats['overdue']) }}</h3><p>عمليات متأخرة</p></div>
</div>

<section class="card">
    <form method="GET" action="{{ route('borrowings.index') }}" class="toolbar">
        <div class="toolbar-filters">
            <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="اسم المستعير أو الأصل أو رمزه">
            <select class="form-control" name="status"><option value="">كل حالات الطلبات</option>
                @foreach(['pending'=>'بانتظار الاعتماد','approved'=>'معتمد','rejected'=>'مرفوض','cancelled'=>'ملغى'] as $key=>$label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div style="display:flex;gap:7px"><button class="btn" type="submit">بحث</button><a class="btn btn-outline" href="{{ route('borrowings.index') }}">إعادة ضبط</a></div>
    </form>
    <div class="panel-head"><div><h2 class="panel-title">طلبات الاستعارة وسجلاتها</h2><div class="panel-note">{{ number_format($requests->total()) }} طلب</div></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>الطلب</th><th>الأصل</th><th>مقدم الطلب</th><th>بداية الاستعارة</th><th>الإرجاع المتوقع</th><th>حالة الطلب / العملية</th><th>الإجراءات</th></tr></thead>
            <tbody>
            @forelse($requests as $item)
                @php
                    $labels = ['pending'=>['بانتظار الاعتماد','warning'],'approved'=>['معتمد','info'],'rejected'=>['مرفوض','danger'],'cancelled'=>['ملغى','muted']];
                    $requestState = $labels[$item->status] ?? [$item->status,'muted'];
                @endphp
                <tr>
                    <td><div class="table-primary">REQ-{{ str_pad((string)$item->id, 5, '0', STR_PAD_LEFT) }}</div><div class="table-secondary">{{ $item->request_date?->format('Y-m-d H:i') }}</div></td>
                    <td><div class="table-primary">{{ $item->asset?->name ?? 'أصل محذوف/غير متاح' }}</div><div class="table-secondary">{{ $item->asset?->asset_tag ?? '—' }}</div></td>
                    <td>{{ $item->requester?->name ?? '—' }}</td><td>{{ $item->start_date?->format('Y-m-d H:i') ?? '—' }}</td><td>{{ $item->due_date?->format('Y-m-d H:i') ?? '—' }}</td>
                    <td>
                        <span class="badge badge-{{ $requestState[1] }}">{{ $requestState[0] }}</span>
                        @if($item->borrowingRecord)
                            @php($record = $item->borrowingRecord)
                            <div style="margin-top:6px"><span class="badge badge-{{ $record->status === 'returned' ? 'success' : ($record->due_at?->isPast() ? 'danger' : 'info') }}">
                                {{ $record->status === 'returned' ? 'تم الإرجاع' : ($record->due_at?->isPast() ? 'متأخر' : 'تم التسليم') }}
                            </span></div>
                        @endif
                        @if($item->status === 'rejected' && $item->rejection_reason)<div class="table-secondary" style="margin-top:5px">السبب: {{ $item->rejection_reason }}</div>@endif
                    </td>
                    <td><div style="display:grid;gap:7px;min-width:180px">
                        @if($item->status === 'pending' && auth()->user()->hasPermission('BORROWING_APPROVE') && $item->user_id !== auth()->id())
                            <form method="POST" action="{{ route('borrowings.approve', $item) }}">@csrf<button class="btn btn-outline" style="padding:6px 9px;width:100%" type="submit">اعتماد الطلب</button></form>
                        @endif
                        @if($item->status === 'pending' && auth()->user()->hasPermission('BORROWING_REJECT') && $item->user_id !== auth()->id())
                            <form method="POST" action="{{ route('borrowings.reject', $item) }}" style="display:grid;gap:5px">@csrf<input class="form-control" name="rejection_reason" placeholder="سبب الرفض" required><button class="btn btn-outline" style="padding:6px 9px;width:100%;color:#a33c44" type="submit">رفض الطلب</button></form>
                        @endif
                        @if($item->status === 'approved' && !$item->borrowingRecord && auth()->user()->hasPermission('BORROWING_ISSUE'))
                            <form method="POST" action="{{ route('borrowings.issue', $item) }}" style="display:grid;gap:5px">@csrf
                                <select class="form-control" name="condition_status" required>
                                    @foreach(['excellent'=>'ممتاز','good'=>'جيد','fair'=>'متوسط','poor'=>'ضعيف','damaged'=>'تالف'] as $key=>$label)<option value="{{ $key }}" @selected($key === 'good')>{{ $label }}</option>@endforeach
                                </select>
                                <input class="form-control" name="checkout_condition" placeholder="ملاحظات حالة التسليم">
                                <button class="btn btn-primary" style="padding:6px 9px;width:100%" type="submit">تسجيل التسليم</button>
                            </form>
                        @endif
                        @if($item->borrowingRecord && in_array($item->borrowingRecord->status, ['active','overdue'], true) && auth()->user()->hasPermission('BORROWING_RETURN'))
                            <form method="POST" action="{{ route('borrowings.return', $item->borrowingRecord) }}" style="display:grid;gap:5px">@csrf
                                <select class="form-control" name="condition_status" required>
                                    @foreach(['excellent'=>'ممتاز','good'=>'جيد','fair'=>'متوسط','poor'=>'ضعيف','damaged'=>'تالف'] as $key=>$label)<option value="{{ $key }}" @selected($key === 'good')>{{ $label }}</option>@endforeach
                                </select>
                                <input class="form-control" name="return_notes" placeholder="ملاحظات الإرجاع">
                                <button class="btn btn-outline" style="padding:6px 9px;width:100%" type="submit">تسجيل الإرجاع</button>
                            </form>
                        @endif
                        @if($item->status !== 'pending' && (!$item->borrowingRecord || $item->borrowingRecord->status === 'returned'))<span class="table-secondary">لا توجد إجراءات متاحة</span>@endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state"><div class="empty-icon">⇄</div><div class="empty-title">لا توجد طلبات استعارة</div><p class="empty-copy">ستظهر الطلبات هنا بعد تقديمها عبر النموذج، ولن تعرض الصفحة سجلات تجريبية.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding-top:17px">{{ $requests->links() }}</div>
</section>
@endsection
