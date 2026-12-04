@extends('layouts.app')

@section('title', 'تصنيفات الأصول | عُدّة')
@section('page-label', 'تصنيفات الأصول')

@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">إدارة بيانات الأصول</div>
        <h1 class="page-title">تصنيفات الأصول</h1>
        <p class="page-subtitle">أنشئ التصنيفات التي تعتمدها مؤسستك، وعدّلها أو عطّلها مع المحافظة على ارتباطات الأصول.</p>
    </div>
    <a class="btn btn-primary" href="{{ route('categories.create') }}">＋ إضافة تصنيف</a>
</div>

@if(session('success'))
    <div class="card" style="border-right:4px solid #168b83;margin-bottom:14px;color:#176b5e">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="card" style="border-right:4px solid #bd4d54;margin-bottom:14px;color:#a33c44">{{ session('error') }}</div>
@endif

<section class="card">
    <form method="GET" action="{{ route('categories.index') }}" class="toolbar">
        <div class="toolbar-filters">
            <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="ابحث باسم التصنيف أو الوصف">
            <select class="form-control" name="status">
                <option value="">كل الحالات</option>
                <option value="active" @selected(request('status') === 'active')>نشط</option>
                <option value="inactive" @selected(request('status') === 'inactive')>غير نشط</option>
            </select>
        </div>
        <div style="display:flex;gap:7px">
            <button class="btn" type="submit">بحث</button>
            <a class="btn btn-outline" href="{{ route('categories.index') }}">إعادة ضبط</a>
        </div>
    </form>

    <div class="panel-head">
        <div><h2 class="panel-title">قائمة التصنيفات</h2><div class="panel-note">{{ number_format($categories->total()) }} تصنيف</div></div>
    </div>

    <div class="table-wrap">
        <table>
            <thead><tr><th>اسم التصنيف</th><th>الوصف</th><th>الأصول المرتبطة</th><th>الحالة</th><th>آخر تحديث</th><th>الإجراءات</th></tr></thead>
            <tbody>
            @forelse($categories as $category)
                <tr>
                    <td><div class="table-primary">{{ $category->name }}</div><div class="table-secondary">CAT-{{ str_pad((string)$category->id, 5, '0', STR_PAD_LEFT) }}</div></td>
                    <td>{{ $category->description ?: '—' }}</td>
                    <td>{{ number_format($category->assets_count) }} <span class="table-secondary">({{ number_format($category->active_assets_count) }} قيد الاستخدام)</span></td>
                    <td><span class="badge badge-{{ $category->status === 'active' ? 'success' : 'muted' }}">{{ $category->status === 'active' ? 'نشط' : 'غير نشط' }}</span></td>
                    <td>{{ $category->updated_at?->format('Y-m-d') ?? '—' }}</td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                            <a class="btn btn-outline" style="padding:6px 9px" href="{{ route('categories.edit', $category) }}">تعديل</a>
                            @if((int) $category->active_assets_count === 0)
                                <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('تأكيد حذف التصنيف؟ ستظل السجلات التاريخية محفوظة.');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-outline" style="padding:6px 9px;color:#a33c44" type="submit">حذف</button>
                                </form>
                            @else
                                <span class="table-secondary" style="align-self:center">الحذف محظور لوجود أصول نشطة</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><div class="empty-icon">◫</div><div class="empty-title">لا توجد تصنيفات بعد</div><p class="empty-copy">ابدأ بإضافة التصنيفات المعتمدة لدى مؤسستك. لن يضيف النظام أسماء افتراضية من تلقاء نفسه.</p><a class="btn btn-primary" style="margin-top:12px" href="{{ route('categories.create') }}">إنشاء أول تصنيف</a></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding-top:17px">{{ $categories->links() }}</div>
</section>
@endsection
