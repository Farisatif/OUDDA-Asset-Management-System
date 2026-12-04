@extends('layouts.app')

@section('title', 'تعديل تصنيف | عُدّة')
@section('page-label', 'تعديل تصنيف')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">إدارة التصنيفات</div><h1 class="page-title">تعديل التصنيف</h1><p class="page-subtitle">تحديث بيانات {{ $category->name }}.</p></div>
    <a class="btn btn-outline" href="{{ route('categories.index') }}">العودة للتصنيفات</a>
</div>

<section class="card" style="max-width:820px">
    <form method="POST" action="{{ route('categories.update', $category) }}">
        @csrf @method('PUT')
        <div class="form-grid">
            <div>
                <label for="name">اسم التصنيف <span style="color:#bd4d54">*</span></label>
                <input class="form-control" id="name" name="name" value="{{ old('name', $category->name) }}" maxlength="255" required>
                @error('name')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="status">حالة التصنيف</label>
                <select class="form-control" id="status" name="status" required>
                    <option value="active" @selected(old('status', $category->status) === 'active')>نشط</option>
                    <option value="inactive" @selected(old('status', $category->status) === 'inactive')>غير نشط</option>
                </select>
                @error('status')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div style="grid-column:1/-1">
                <label for="description">الوصف</label>
                <textarea class="form-control" id="description" name="description" rows="4">{{ old('description', $category->description) }}</textarea>
                @error('description')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
        </div>
        <div style="display:flex;gap:9px;margin-top:22px;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit">حفظ التعديلات</button>
            <a class="btn btn-outline" href="{{ route('categories.index') }}">إلغاء</a>
        </div>
    </form>
</section>
@endsection
