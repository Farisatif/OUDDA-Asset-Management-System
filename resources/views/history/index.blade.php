@extends('layouts.app')

@section('title', 'سجل دورة حياة الأصول | عُدّة')
@section('page-label', 'سجل دورة الحياة')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">التتبع التاريخي</div><h1 class="page-title">سجل دورة حياة الأصول</h1><p class="page-subtitle">تسلسل زمني للإنشاء والتعديل والنقل والفحص والاستعارة والصيانة والإخراج من الخدمة.</p></div>
</div>
<section class="card">
    <form method="GET" action="{{ route('history.index') }}" class="toolbar">
        <div class="toolbar-filters">
            <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="اسم الأصل أو رمزه">
            <select class="form-control" name="event_type"><option value="">كل الأحداث</option>@foreach($eventTypes as $type)<option value="{{ $type }}" @selected(request('event_type') === $type)>{{ $type }}</option>@endforeach</select>
        </div>
        <div style="display:flex;gap:7px"><button class="btn" type="submit">بحث</button><a class="btn btn-outline" href="{{ route('history.index') }}">إعادة ضبط</a></div>
    </form>
    <div style="display:grid;gap:0">
        @forelse($events as $event)
            <article style="padding:15px 18px;border-bottom:1px solid var(--line);position:relative">
                <div class="eyebrow">{{ $event->event_at?->format('Y-m-d H:i:s') ?? '—' }} · {{ $event->event_type }}</div>
                <div class="table-primary" style="margin-top:5px">{{ $event->asset?->name ?? 'أصل غير متاح' }} · {{ $event->asset?->asset_tag ?? '—' }}</div>
                <p style="font-size:12px;line-height:1.7;color:#596a7e;margin:6px 0">{{ $event->description }}</p>
                <div class="panel-note">المنفذ: {{ $event->actor?->name ?? 'مستخدم غير متاح' }}</div>
                @if($event->old_values || $event->new_values)
                    <details style="margin-top:8px">
                        <summary style="font-size:11px;color:#168b83;cursor:pointer">عرض تفاصيل التغيير</summary>
                        <div class="form-grid" style="margin-top:10px">
                            <div><label>القيم السابقة</label><pre style="white-space:pre-wrap;font-size:10px;background:#f5f7fa;padding:10px;border-radius:8px;direction:ltr">{{ json_encode($event->old_values, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></div>
                            <div><label>القيم الجديدة</label><pre style="white-space:pre-wrap;font-size:10px;background:#f5f7fa;padding:10px;border-radius:8px;direction:ltr">{{ json_encode($event->new_values, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></div>
                        </div>
                    </details>
                @endif
            </article>
        @empty
            <div class="empty-state"><div class="empty-title">لا توجد أحداث تاريخية</div></div>
        @endforelse
    </div>
    <div style="padding-top:17px">{{ $events->links() }}</div>
</section>
@endsection
