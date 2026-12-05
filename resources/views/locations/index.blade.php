@extends('layouts.app')

@section('title', 'المواقع والمستودعات | عُدّة')
@section('page-label', 'المواقع والمستودعات')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">توزيع الأصول وتتبع مواقعها</div><h1 class="page-title">المواقع والمستودعات</h1><p class="page-subtitle">إدارة مواقع حفظ الأصول، والمباني أو الفروع، والغرف والمناطق المرتبطة بها.</p></div>
    <a class="btn btn-primary" href="{{ route('locations.create') }}">＋ إضافة موقع</a>
</div>

@if(session('success'))
    <div class="card" style="border-right:4px solid #168b83;margin-bottom:14px;color:#176b5e">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="card" style="border-right:4px solid #bd4d54;margin-bottom:14px;color:#a33c44">{{ session('error') }}</div>
@endif

<section class="card">
    <form method="GET" action="{{ route('locations.index') }}" class="toolbar">
        <div class="toolbar-filters">
            <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="اسم الموقع أو المبنى أو الغرفة">
            <select class="form-control" name="status">
                <option value="">كل الحالات</option>
                <option value="active" @selected(request('status') === 'active')>نشط</option>
                <option value="inactive" @selected(request('status') === 'inactive')>غير نشط</option>
            </select>
        </div>
        <div style="display:flex;gap:7px">
            <button class="btn" type="submit">بحث</button>
            <a class="btn btn-outline" href="{{ route('locations.index') }}">إعادة ضبط</a>
        </div>
    </form>

    <div class="panel-head"><div><h2 class="panel-title">سجل المواقع</h2><div class="panel-note">{{ number_format($locations->total()) }} موقع</div></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>اسم الموقع</th><th>المبنى / الفرع</th><th>الطابق</th><th>الغرفة / المنطقة</th><th>الأصول</th><th>عمليات الجرد</th><th>الحالة</th><th>الإجراءات</th></tr></thead>
            <tbody>
            @forelse($locations as $location)
                <tr>
                    <td><div class="table-primary">{{ $location->name }}</div><div class="table-secondary">LOC-{{ str_pad((string)$location->id, 5, '0', STR_PAD_LEFT) }}</div></td>
                    <td>{{ $location->building ?: '—' }}</td>
                    <td>{{ $location->floor ?: '—' }}</td>
                    <td>{{ $location->room ?: '—' }}</td>
                    <td>{{ number_format($location->assets_count) }}</td>
                    <td>{{ number_format($location->inventories_count) }}</td>
                    <td><span class="badge badge-{{ $location->status === 'active' ? 'success' : 'muted' }}">{{ $location->status === 'active' ? 'نشط' : 'غير نشط' }}</span></td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                            <a class="btn btn-outline" style="padding:6px 9px" href="{{ route('locations.edit', $location) }}">تعديل</a>
                            @if($location->assets_count === 0 && $location->inventories_count === 0)
                                <form method="POST" action="{{ route('locations.destroy', $location) }}" onsubmit="return confirm('تأكيد حذف الموقع؟');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-outline" style="padding:6px 9px;color:#a33c44" type="submit">حذف</button>
                                </form>
                            @else
                                <span class="table-secondary" style="align-self:center">مرتبط بسجلات</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state"><div class="empty-icon">⌖</div><div class="empty-title">لا توجد مواقع مسجلة</div><p class="empty-copy">أضف المواقع والمستودعات والفروع التي تعتمدها مؤسستك لربط الأصول بها.</p><a class="btn btn-primary" style="margin-top:12px" href="{{ route('locations.create') }}">إضافة أول موقع</a></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding-top:17px">{{ $locations->links() }}</div>
</section>
@endsection
