@extends('layouts.app')

@section('title', 'سجل التدقيق | عُدّة')
@section('page-label', 'سجل التدقيق')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">الرقابة والمساءلة</div><h1 class="page-title">سجل التدقيق والأنشطة</h1><p class="page-subtitle">سجل للعمليات الإدارية والحساسة، يتضمن المنفذ والكيان والوقت وبيانات التغيير المتاحة.</p></div>
</div>
<section class="card">
    <form method="GET" action="{{ route('audit.index') }}" class="toolbar">
        <div class="toolbar-filters">
            <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="الإجراء أو الوصف أو المستخدم">
            <input class="form-control" type="date" name="date" value="{{ request('date') }}">
        </div>
        <div style="display:flex;gap:7px"><button class="btn" type="submit">بحث</button><a class="btn btn-outline" href="{{ route('audit.index') }}">إعادة ضبط</a></div>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>التاريخ والوقت</th><th>المنفذ</th><th>الإجراء</th><th>السجل المستهدف</th><th>الوصف</th><th>IP</th><th>التفاصيل</th></tr></thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td>{{ $log->created_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                    <td>{{ $log->actor?->name ?? 'النظام / مستخدم محذوف' }}</td>
                    <td><span class="badge badge-info">{{ $log->action }}</span></td>
                    <td>{{ class_basename($log->entity_type ?: '') }} #{{ $log->entity_id ?? '—' }}</td>
                    <td>{{ $log->description ?: '—' }}</td>
                    <td dir="ltr">{{ $log->ip_address ?: '—' }}</td>
                    <td>
                        @if($log->old_values || $log->new_values || $log->result)
                            <details><summary style="cursor:pointer;color:#168b83">عرض</summary>
                                <div style="max-width:360px;white-space:pre-wrap;font-size:10px;direction:ltr">
                                    <strong>OLD</strong>{{ json_encode($log->old_values, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}
                                    <strong>NEW</strong>{{ json_encode($log->new_values, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}
                                    <strong>RESULT</strong>{{ $log->result }}
                                    <strong>AGENT</strong>{{ $log->user_agent }}
                                </div>
                            </details>
                        @else — @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state"><div class="empty-title">لا توجد سجلات تدقيق</div></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding-top:17px">{{ $logs->links() }}</div>
</section>
@endsection
