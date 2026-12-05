@extends('layouts.app')

@section('title', 'تعديل موقع | عُدّة')
@section('page-label', 'تعديل موقع')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">إدارة المواقع</div><h1 class="page-title">تعديل الموقع</h1><p class="page-subtitle">تحديث بيانات {{ $location->name }}.</p></div>
    <a class="btn btn-outline" href="{{ route('locations.index') }}">العودة للمواقع</a>
</div>

<section class="card" style="max-width:900px">
    <form method="POST" action="{{ route('locations.update', $location) }}">
        @csrf @method('PUT')
        <div class="form-grid">
            <div>
                <label for="name">اسم الموقع <span style="color:#bd4d54">*</span></label>
                <input class="form-control" id="name" name="name" value="{{ old('name', $location->name) }}" maxlength="255" required>
                @error('name')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="building">المبنى أو الفرع</label>
                <input class="form-control" id="building" name="building" value="{{ old('building', $location->building) }}" maxlength="255">
                @error('building')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="floor">الطابق</label>
                <input class="form-control" id="floor" name="floor" value="{{ old('floor', $location->floor) }}" maxlength="100">
                @error('floor')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="room">رقم الغرفة أو المنطقة</label>
                <input class="form-control" id="room" name="room" value="{{ old('room', $location->room) }}" maxlength="100">
                @error('room')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="status">حالة الموقع</label>
                <select class="form-control" id="status" name="status" required>
                    <option value="active" @selected(old('status', $location->status) === 'active')>نشط</option>
                    <option value="inactive" @selected(old('status', $location->status) === 'inactive')>غير نشط</option>
                </select>
                @error('status')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div style="grid-column:1/-1">
                <label for="description">وصف الموقع</label>
                <textarea class="form-control" id="description" name="description" rows="4">{{ old('description', $location->description) }}</textarea>
                @error('description')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
        </div>
        <div style="display:flex;gap:9px;margin-top:22px;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit">حفظ التعديلات</button>
            <a class="btn btn-outline" href="{{ route('locations.index') }}">إلغاء</a>
        </div>
    </form>
</section>
@endsection
