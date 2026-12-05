@extends('layouts.app')

@section('title', 'الصيانة والأعطال | عُدّة')
@section('page-label', 'الصيانة والأعطال')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">العمليات التشغيلية</div><h1 class="page-title">الصيانة والأعطال</h1><p class="page-subtitle">متابعة البلاغات وإسنادها للفنيين وتوثيق الأعمال والقطع والتكلفة والنتيجة الفنية.</p></div>
    @if(auth()->user()->hasPermission('MAINTENANCE_CREATE'))<a class="btn btn-primary" href="{{ route('maintenance.create') }}">＋ تسجيل بلاغ</a>@endif
</div>
@if(session('success'))<div class="card" style="border-right:4px solid #168b83;margin-bottom:14px;color:#176b5e">{{ session('success') }}</div>@endif
@if(session('error'))<div class="card" style="border-right:4px solid #bd4d54;margin-bottom:14px;color:#a33c44">{{ session('error') }}</div>@endif
@if($errors->any())<div class="card" style="border-right:4px solid #bd4d54;margin-bottom:14px;color:#a33c44">{{ $errors->first() }}</div>@endif

<div class="stats-grid">
    <div class="stat-card"><h3>{{ number_format($stats['open']) }}</h3><p>بلاغات جديدة</p></div>
    <div class="stat-card"><h3>{{ number_format($stats['assigned']) }}</h3><p>مسندة إلى فني</p></div>
    <div class="stat-card"><h3>{{ number_format($stats['in_progress']) }}</h3><p>قيد التنفيذ</p></div>
    <div class="stat-card"><h3>{{ number_format($stats['completed']) }}</h3><p>مكتملة</p></div>
</div>

<section class="card">
    <form method="GET" action="{{ route('maintenance.index') }}" class="toolbar">
        <div class="toolbar-filters">
            <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="عنوان البلاغ أو نوع العطل أو الأصل">
            <select class="form-control" name="status">
                <option value="">كل الحالات</option>
                @foreach(['open'=>'جديد','assigned'=>'مسند','in_progress'=>'قيد التنفيذ','completed'=>'مكتمل','rejected'=>'مرفوض'] as $key=>$label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div style="display:flex;gap:7px"><button class="btn" type="submit">بحث</button><a class="btn btn-outline" href="{{ route('maintenance.index') }}">إعادة ضبط</a></div>
    </form>
    <div class="panel-head"><div><h2 class="panel-title">سجل بلاغات الصيانة</h2><div class="panel-note">{{ number_format($requests->total()) }} بلاغ</div></div></div>

    <div style="display:grid;gap:15px">
    @forelse($requests as $item)
        @php
            $states = ['open'=>['جديد','warning'],'assigned'=>['مسند إلى فني','info'],'in_progress'=>['قيد التنفيذ','info'],'completed'=>['مكتمل','success'],'rejected'=>['مرفوض','danger']];
            $state = $states[$item->status] ?? [$item->status,'muted'];
            $priorities = ['low'=>'منخفضة','medium'=>'متوسطة','high'=>'عالية','urgent'=>'عاجلة'];
        @endphp
        <article style="border:1px solid var(--line);border-radius:13px;padding:16px">
            <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start">
                <div>
                    <div class="eyebrow">MNT-{{ str_pad((string)$item->id, 5, '0', STR_PAD_LEFT) }} · {{ $item->reported_at?->format('Y-m-d H:i') }}</div>
                    <h3 style="margin:6px 0;color:#263a54;font-size:16px">{{ $item->title }}</h3>
                    <div class="panel-note">{{ $item->asset?->asset_tag }} — {{ $item->asset?->name }} · {{ $item->problem_type }}</div>
                </div>
                <div style="display:flex;gap:7px;flex-wrap:wrap">
                    <span class="badge badge-{{ $state[1] }}">{{ $state[0] }}</span>
                    <span class="badge badge-{{ $item->priority === 'urgent' ? 'danger' : ($item->priority === 'high' ? 'warning' : 'muted') }}">الأولوية: {{ $priorities[$item->priority] ?? $item->priority }}</span>
                </div>
            </div>
            <p style="font-size:12px;line-height:1.8;color:#53647a;margin:12px 0">{{ $item->description }}</p>
            <div class="panel-note">مقدم البلاغ: {{ $item->reporter?->name ?? '—' }} · الفني: {{ $item->assignee?->name ?? 'غير مسند' }}</div>
            @if($item->started_at)<div class="panel-note" style="margin-top:4px">بدء العمل: {{ $item->started_at->format('Y-m-d H:i') }}</div>@endif
            @if($item->completed_at)<div class="panel-note" style="margin-top:4px">تاريخ الإكمال: {{ $item->completed_at->format('Y-m-d H:i') }}</div>@endif

            @if($item->records->isNotEmpty())
                @foreach($item->records as $record)
                    <div style="margin-top:13px;padding:12px;background:#f7f9fb;border-radius:10px">
                        <div class="table-primary">سجل الإصلاح</div>
                        <p class="panel-note" style="margin-top:7px"><strong>الإجراء:</strong> {{ $record->action_taken }}</p>
                        <p class="panel-note"><strong>النتيجة الفنية:</strong> {{ $record->result }}</p>
                        <p class="panel-note"><strong>القطع المستخدمة:</strong> {{ $record->parts_used ?: '—' }}</p>
                        @if(auth()->user()->hasPermission('MAINTENANCECOSTVIEW'))
                            <p class="panel-note"><strong>التكلفة:</strong> {{ $record->cost !== null ? number_format((float)$record->cost,2).' '.($record->cost_currency ?? '') : 'غير مسجلة' }}</p>
                        @endif
                        <p class="panel-note"><strong>حالة الأصل بعد الصيانة:</strong> {{ $record->asset_final_status }}</p>
                    </div>
                @endforeach
            @endif

            <div style="margin-top:14px;display:flex;gap:12px;flex-wrap:wrap;align-items:flex-start">
                @if(in_array($item->status, ['open','assigned'], true) && auth()->user()->hasPermission('MAINTENANCE_ASSIGN'))
                    <form method="POST" action="{{ route('maintenance.assign', $item) }}" style="display:flex;gap:7px;flex-wrap:wrap">
                        @csrf
                        <select class="form-control" name="assigned_to" required>
                            <option value="">اختر فني الصيانة</option>
                            @foreach($technicians as $technician)
                                <option value="{{ $technician->id }}" @selected($item->assigned_to == $technician->id)>{{ $technician->name }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-outline" type="submit" @disabled($technicians->isEmpty())>إسناد / إعادة إسناد</button>
                    </form>
                @endif

                @if($item->status === 'assigned' && $item->assigned_to === auth()->id() && auth()->user()->hasPermission('MAINTENANCE_START'))
                    <form method="POST" action="{{ route('maintenance.start', $item) }}">@csrf<button class="btn btn-primary" type="submit">بدء العمل</button></form>
                @endif

                @if($item->status === 'in_progress' && $item->assigned_to === auth()->id() && auth()->user()->hasPermission('MAINTENANCE_COMPLETE'))
                    <details style="flex-basis:100%">
                        <summary class="btn btn-outline" style="display:inline-block;cursor:pointer">تسجيل نتيجة الإصلاح وإكمال الطلب</summary>
                        <form method="POST" action="{{ route('maintenance.complete', $item) }}" style="margin-top:12px;display:grid;gap:10px;max-width:720px">
                            @csrf
                            <div><label>الإجراء المتخذ <span style="color:#bd4d54">*</span></label><textarea class="form-control" name="action_taken" rows="3" required></textarea></div>
                            <div><label>القطع المستخدمة</label><textarea class="form-control" name="parts_used" rows="2"></textarea></div>
                            <div class="form-grid">
                                <div><label>تكلفة الصيانة</label><input class="form-control" type="number" min="0" step="0.01" name="cost"></div>
                                <div><label>رمز العملة</label><input class="form-control" name="cost_currency" maxlength="3" minlength="3" pattern="[A-Z]{3}" placeholder="USD"></div>
                            </div>
                            <div><label>النتيجة الفنية <span style="color:#bd4d54">*</span></label><textarea class="form-control" name="result" rows="3" required></textarea></div>
                            <div><label>حالة الأصل النهائية <span style="color:#bd4d54">*</span></label>
                                <select class="form-control" name="asset_final_status" required>
                                    <option value="available">متاح / أعيد للخدمة</option>
                                    <option value="damaged">تالف</option>
                                    <option value="retired">خارج الخدمة</option>
                                </select>
                            </div>
                            <div><label>ملاحظات</label><textarea class="form-control" name="notes" rows="2"></textarea></div>
                            <button class="btn btn-primary" type="submit">حفظ نتيجة الصيانة</button>
                        </form>
                    </details>
                @endif
            </div>
        </article>
    @empty
        <div class="empty-state"><div class="empty-icon">⚙</div><div class="empty-title">لا توجد بلاغات صيانة</div><p class="empty-copy">ستظهر البلاغات المسجلة هنا. لا توجد بيانات تجريبية في هذه القائمة.</p></div>
    @endforelse
    </div>
    <div style="padding-top:17px">{{ $requests->links() }}</div>
</section>
@endsection
