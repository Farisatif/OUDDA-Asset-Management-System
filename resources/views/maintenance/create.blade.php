@extends('layouts.app')

@section('title', 'بلاغ صيانة جديد | عُدّة')
@section('page-label', 'تسجيل بلاغ صيانة')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">الصيانة والأعطال</div><h1 class="page-title">تسجيل بلاغ صيانة</h1><p class="page-subtitle">سجل العطل المرتبط بأصل محدد ليتم إسناده إلى فني صيانة ومتابعة إجراءاته.</p></div>
    <a class="btn btn-outline" href="{{ route('maintenance.index') }}">العودة للصيانة</a>
</div>
@if($assets->isEmpty())
    <div class="card" style="border-right:4px solid #c6a66b;margin-bottom:15px">لا توجد أصول متاحة لفتح بلاغ صيانة حالياً. الأصول المستعارة أو الخارجة من الخدمة غير متاحة لهذا الإجراء.</div>
@endif
<section class="card" style="max-width:900px">
    <form method="POST" action="{{ route('maintenance.store') }}">
        @csrf
        <div class="form-grid">
            <div>
                <label for="asset_id">الأصل <span style="color:#bd4d54">*</span></label>
                <select class="form-control" id="asset_id" name="asset_id" required @disabled($assets->isEmpty())>
                    <option value="">اختر الأصل</option>
                    @foreach($assets as $asset)
                        <option value="{{ $asset->id }}" @selected(old('asset_id') == $asset->id)>{{ $asset->asset_tag }} — {{ $asset->name }} ({{ $asset->status }})</option>
                    @endforeach
                </select>
                @error('asset_id')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="title">عنوان البلاغ <span style="color:#bd4d54">*</span></label>
                <input class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="255" required>
                @error('title')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="problem_type">نوع المشكلة / العطل <span style="color:#bd4d54">*</span></label>
                <input class="form-control" id="problem_type" name="problem_type" value="{{ old('problem_type') }}" maxlength="255" required>
                @error('problem_type')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="priority">الأولوية <span style="color:#bd4d54">*</span></label>
                <select class="form-control" id="priority" name="priority" required>
                    @foreach(['low'=>'منخفضة','medium'=>'متوسطة','high'=>'عالية','urgent'=>'عاجلة'] as $key=>$label)
                        <option value="{{ $key }}" @selected(old('priority','medium') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('priority')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div style="grid-column:1/-1">
                <label for="description">وصف العطل بالتفصيل <span style="color:#bd4d54">*</span></label>
                <textarea class="form-control" id="description" name="description" rows="5" required maxlength="10000">{{ old('description') }}</textarea>
                @error('description')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div style="grid-column:1/-1">
                <label for="notes">ملاحظات إضافية</label>
                <textarea class="form-control" id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea>
                @error('notes')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
        </div>
        <div style="margin-top:22px;display:flex;gap:9px;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit" @disabled($assets->isEmpty())>حفظ بلاغ الصيانة</button>
            <a class="btn btn-outline" href="{{ route('maintenance.index') }}">إلغاء</a>
        </div>
    </form>
</section>
@endsection
