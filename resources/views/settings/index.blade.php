@extends('layouts.app')

@section('title', 'إعدادات النظام | عُدّة')
@section('page-label', 'إعدادات النظام')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">تهيئة المنصة</div><h1 class="page-title">إعدادات النظام</h1><p class="page-subtitle">إدارة مفاتيح إعدادات النظام وقيمها ووصف الغرض منها. لا يفرض النظام قيماً لم تعتمدها المؤسسة.</p></div>
</div>
@if(session('success'))<div class="card" style="border-right:4px solid #168b83;margin-bottom:14px;color:#176b5e">{{ session('success') }}</div>@endif
@if($errors->any())<div class="card" style="border-right:4px solid #bd4d54;margin-bottom:14px;color:#a33c44">{{ $errors->first() }}</div>@endif

<section class="card" style="margin-bottom:18px">
    <h2 class="panel-title">إضافة إعداد</h2>
    <form method="POST" action="{{ route('settings.store') }}" class="form-grid" style="margin-top:14px">
        @csrf
        <div><label for="key">المفتاح الفريد</label><input class="form-control" id="key" name="key" value="{{ old('key') }}" required pattern="[a-z][a-z0-9_.-]*" maxlength="255" placeholder="system_name"></div>
        <div><label for="group">المجموعة</label><input class="form-control" id="group" name="group" value="{{ old('group','general') }}" maxlength="100" required></div>
        <div style="grid-column:1/-1"><label for="description">الوصف</label><input class="form-control" id="description" name="description" value="{{ old('description') }}" maxlength="500"></div>
        <div style="grid-column:1/-1"><label for="value">القيمة</label><textarea class="form-control" id="value" name="value" rows="2">{{ old('value') }}</textarea></div>
        <div><button class="btn btn-primary" type="submit">إضافة الإعداد</button></div>
    </form>
</section>

<section class="card">
    <div class="panel-head"><div><h2 class="panel-title">الإعدادات المعرفة</h2><div class="panel-note">{{ number_format($settings->total()) }} إعداد</div></div></div>
    <div style="display:grid;gap:12px">
        @forelse($settings as $setting)
            <form method="POST" action="{{ route('settings.update', $setting) }}" style="border:1px solid var(--line);padding:14px;border-radius:12px">
                @csrf @method('PUT')
                <div class="form-grid">
                    <div><label>المفتاح</label><input class="form-control" value="{{ $setting->key }}" disabled></div>
                    <div><label>المجموعة</label><input class="form-control" name="group" value="{{ $setting->group }}" required maxlength="100"></div>
                    <div style="grid-column:1/-1"><label>الوصف</label><input class="form-control" name="description" value="{{ $setting->description }}" maxlength="500"></div>
                    <div style="grid-column:1/-1"><label>القيمة</label><textarea class="form-control" name="value" rows="2">{{ $setting->value }}</textarea></div>
                </div>
                <button class="btn btn-outline" style="margin-top:10px" type="submit">حفظ الإعداد</button>
            </form>
        @empty
            <div class="empty-state"><div class="empty-title">لا توجد إعدادات معرفة بعد</div><p class="empty-copy">أضف المفاتيح والقيم التي تحتاجها المؤسسة بعد اعتمادها.</p></div>
        @endforelse
    </div>
    <div style="padding-top:17px">{{ $settings->links() }}</div>
</section>
@endsection
