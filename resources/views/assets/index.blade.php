@extends('layouts.app')

@section('title', 'سجل الأصول | عُدّة')
@section('page-label', 'سجل الأصول')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">إدارة دورة حياة الأصول</div><h1 class="page-title">سجل الأصول والمعدات</h1><p class="page-subtitle">سجل موحد قابل للبحث والتصفية حسب التصنيف والموقع والحالة.</p></div>
    <a href="{{ url('/assets/create') }}" class="btn btn-primary">＋ إضافة أصل جديد</a>
</div>

@if(session('success'))
    <div class="card" style="border-right:4px solid #168b83;margin-bottom:14px;color:#176b5e">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="card" style="border-right:4px solid #bd4d54;margin-bottom:14px;color:#a33c44">{{ session('error') }}</div>
@endif

<section class="card">
    <form method="GET" action="{{ url('/assets') }}" class="toolbar">
        <div class="toolbar-filters">
            <input class="form-control" style="min-width:230px" type="search" name="search" value="{{ request('search') }}" placeholder="الاسم، رقم الأصل، الرقم التسلسلي">
            <select class="form-control" name="status">
                <option value="">كل الحالات</option>
                @foreach(['available'=>'متاح','borrowed'=>'مستعار','maintenance'=>'تحت الصيانة','damaged'=>'تالف','retired'=>'خارج الخدمة'] as $key=>$label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select class="form-control" name="category_id">
                <option value="">كل التصنيفات</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected((string)request('category_id') === (string)$category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <select class="form-control" name="location_id">
                <option value="">كل المواقع</option>
                @foreach($locations as $location)
                    <option value="{{ $location->id }}" @selected((string)request('location_id') === (string)$location->id)>{{ $location->name }}</option>
                @endforeach
            </select>
        </div>
        <div style="display:flex;gap:7px">
            <button class="btn" type="submit">تطبيق التصفية</button>
            <a class="btn btn-outline" href="{{ url('/assets') }}">إعادة ضبط</a>
        </div>
    </form>

    <div class="panel-head">
        <div><h2 class="panel-title">الأصول المسجلة</h2><div class="panel-note">عدد النتائج: {{ number_format($assets->total()) }}</div></div>
        <span class="badge badge-info">15 سجل في الصفحة</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>الأصل</th><th>التصنيف</th><th>الموقع الحالي</th><th>الحالة التشغيلية</th><th>الحالة الفنية</th><th>تاريخ التسجيل</th><th>الإجراء</th></tr></thead>
            <tbody>
            @forelse($assets as $asset)
                @php
                    $statusMap = ['available'=>['متاح','success'],'borrowed'=>['مستعار','warning'],'maintenance'=>['تحت الصيانة','info'],'damaged'=>['تالف','danger'],'retired'=>['خارج الخدمة','muted']];
                    $status = $statusMap[$asset->status] ?? [$asset->status,'muted'];
                @endphp
                <tr>
                    <td><div class="table-primary">{{ $asset->name }}</div><div class="table-secondary">{{ $asset->asset_tag }} · {{ $asset->serial_number ?: 'لا يوجد رقم تسلسلي' }}</div></td>
                    <td>{{ $asset->category?->name ?? 'غير مصنف' }}</td>
                    <td>{{ $asset->location?->name ?? 'غير محدد' }}</td>
                    <td><span class="badge badge-{{ $status[1] }}">{{ $status[0] }}</span></td>
                    <td>{{ $asset->condition_status ?: '—' }}</td>
                    <td>{{ $asset->created_at?->format('Y-m-d') ?? '—' }}</td>
                    <td><a class="btn btn-outline" style="padding:6px 10px" href="{{ url('/assets/'.$asset->id) }}">التفاصيل ←</a></td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state"><div class="empty-icon">▣</div><div class="empty-title">لا توجد أصول مطابقة</div><p class="empty-copy">جرّب تغيير كلمات البحث أو معايير التصفية.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding-top:17px">{{ $assets->links() }}</div>
</section>
@endsection
