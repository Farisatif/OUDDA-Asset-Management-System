@extends('layouts.app')

@section('title', 'الجرد والتحقق | عُدّة')
@section('page-label', 'الجرد والتحقق')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">التحقق الميداني</div><h1 class="page-title">الجرد والتحقق من الأصول</h1><p class="page-subtitle">إنشاء جولات جرد حسب الموقع ومقارنة الأصول المتوقع وجودها بما تم العثور عليه فعلياً.</p></div>
    @if(auth()->user()->hasPermission('ASSET_CREATE'))
        <a class="btn btn-primary" href="{{ route('inventories.create') }}">＋ بدء عملية جرد</a>
    @endif
</div>
@if(session('success'))<div class="card" style="border-right:4px solid #168b83;margin-bottom:14px;color:#176b5e">{{ session('success') }}</div>@endif

<section class="card">
    <form method="GET" action="{{ route('inventories.index') }}" class="toolbar">
        <div class="toolbar-filters">
            <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="اسم عملية الجرد أو الموقع">
            <select class="form-control" name="status">
                <option value="">كل الحالات</option>
                <option value="in_progress" @selected(request('status') === 'in_progress')>قيد التنفيذ</option>
                <option value="completed" @selected(request('status') === 'completed')>مكتمل</option>
            </select>
        </div>
        <div style="display:flex;gap:7px"><button class="btn" type="submit">بحث</button><a class="btn btn-outline" href="{{ route('inventories.index') }}">إعادة ضبط</a></div>
    </form>
    <div class="panel-head"><div><h2 class="panel-title">سجل عمليات الجرد</h2><div class="panel-note">{{ number_format($inventories->total()) }} عملية</div></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>عملية الجرد</th><th>الموقع المستهدف</th><th>المسؤول</th><th>تاريخ البدء</th><th>المتوقع</th><th>تم العثور عليه</th><th>مفقود</th><th>مكتشف</th><th>الحالة</th></tr></thead>
            <tbody>
            @forelse($inventories as $inventory)
                <tr>
                    <td><a class="table-primary" href="{{ route('inventories.show', $inventory) }}">{{ $inventory->name }}</a><div class="table-secondary">INV-{{ str_pad((string)$inventory->id, 5, '0', STR_PAD_LEFT) }}</div></td>
                    <td>{{ $inventory->location?->name ?? '—' }}</td>
                    <td>{{ $inventory->responsibleUser?->name ?? '—' }}</td>
                    <td>{{ $inventory->started_at?->format('Y-m-d H:i') ?? '—' }}</td>
                    <td>{{ number_format($inventory->items_count - $inventory->discovered_count) }}</td>
                    <td>{{ number_format($inventory->found_count) }}</td>
                    <td>{{ number_format($inventory->missing_count) }}</td>
                    <td>{{ number_format($inventory->discovered_count) }}</td>
                    <td><span class="badge badge-{{ $inventory->status === 'completed' ? 'success' : 'info' }}">{{ $inventory->status === 'completed' ? 'مكتمل' : 'قيد التنفيذ' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="9"><div class="empty-state"><div class="empty-icon">▤</div><div class="empty-title">لا توجد عمليات جرد</div><p class="empty-copy">ابدأ عملية جديدة باختيار موقع. ستُدرج الأصول المسجلة في ذلك الموقع ضمن الأصول المتوقع جردها.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding-top:17px">{{ $inventories->links() }}</div>
</section>
@endsection
