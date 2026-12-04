@extends('layouts.app')

@section('title', 'بدء عملية جرد | عُدّة')
@section('page-label', 'بدء عملية جرد')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">الجرد والتحقق</div><h1 class="page-title">بدء عملية جرد جديدة</h1><p class="page-subtitle">حدد اسم الجولة والموقع المستهدف. سيُنشئ النظام قائمة الأصول المتوقع وجودها في الموقع.</p></div>
    <a class="btn btn-outline" href="{{ route('inventories.index') }}">العودة للجرد</a>
</div>
@if($locations->isEmpty())<div class="card" style="border-right:4px solid #c6a66b;margin-bottom:15px">لا توجد مواقع نشطة. أنشئ موقعاً أولاً من صفحة المواقع والمستودعات.</div>@endif
<section class="card" style="max-width:850px">
    <form method="POST" action="{{ route('inventories.store') }}">
        @csrf
        <div class="form-grid">
            <div style="grid-column:1/-1">
                <label for="name">اسم عملية الجرد <span style="color:#bd4d54">*</span></label>
                <input class="form-control" id="name" name="name" value="{{ old('name') }}" maxlength="255" required placeholder="اسم الجولة أو الحملة">
                @error('name')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div style="grid-column:1/-1">
                <label for="location_id">الموقع المستهدف <span style="color:#bd4d54">*</span></label>
                <select class="form-control" id="location_id" name="location_id" required @disabled($locations->isEmpty())>
                    <option value="">اختر موقعاً نشطاً</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}" @selected(old('location_id') == $location->id)>{{ $location->name }}{{ $location->building ? ' — '.$location->building : '' }}{{ $location->room ? ' — '.$location->room : '' }}</option>
                    @endforeach
                </select>
                @error('location_id')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div style="grid-column:1/-1">
                <label for="notes">ملاحظات / نطاق الجرد</label>
                <textarea class="form-control" id="notes" name="notes" rows="4" maxlength="10000">{{ old('notes') }}</textarea>
                @error('notes')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
        </div>
        <div style="display:flex;gap:9px;margin-top:22px;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit" @disabled($locations->isEmpty())>بدء الجرد وإنشاء قائمة الأصول</button>
            <a class="btn btn-outline" href="{{ route('inventories.index') }}">إلغاء</a>
        </div>
    </form>
</section>
@endsection
