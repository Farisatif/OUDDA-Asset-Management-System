@extends('layouts.app')

@section('title', 'تسجيل فحص | عُدّة')
@section('page-label', 'تسجيل فحص')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">سجلات الفحص</div><h1 class="page-title">تسجيل فحص أصل</h1><p class="page-subtitle">سجل نتيجة الفحص والملاحظات، وسيُحفظ اسم الفاحص وتاريخ الفحص تلقائياً.</p></div>
    <a class="btn btn-outline" href="{{ route('inspections.index') }}">العودة للفحوصات</a>
</div>
<section class="card" style="max-width:900px">
    <form method="POST" action="{{ route('inspections.store') }}">
        @csrf
        <div class="form-grid">
            <div style="grid-column:1/-1">
                <label for="asset_id">الأصل <span style="color:#bd4d54">*</span></label>
                <select class="form-control" id="asset_id" name="asset_id" required>
                    <option value="">اختر الأصل</option>
                    @foreach($assets as $asset)
                        <option value="{{ $asset->id }}" @selected(old('asset_id') == $asset->id)>{{ $asset->asset_tag }} — {{ $asset->name }} · {{ $asset->status }}</option>
                    @endforeach
                </select>
                @error('asset_id')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="inspection_type">نوع الفحص <span style="color:#bd4d54">*</span></label>
                <select class="form-control" id="inspection_type" name="inspection_type" required>
                    <option value="routine" @selected(old('inspection_type','routine') === 'routine')>فحص دوري</option>
                    <option value="damage" @selected(old('inspection_type') === 'damage')>فحص بسبب تلف</option>
                </select>
                @error('inspection_type')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="condition_status">الحالة الفنية <span style="color:#bd4d54">*</span></label>
                <select class="form-control" id="condition_status" name="condition_status" required>
                    @foreach(['excellent'=>'ممتاز','good'=>'جيد','fair'=>'متوسط','poor'=>'ضعيف','damaged'=>'تالف'] as $key=>$label)
                        <option value="{{ $key }}" @selected(old('condition_status','good') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('condition_status')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div style="grid-column:1/-1">
                <label for="notes">الملاحظات والعيوب والنواقص</label>
                <textarea class="form-control" id="notes" name="notes" rows="5" maxlength="10000">{{ old('notes') }}</textarea>
                @error('notes')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
        </div>
        <div style="margin-top:22px;display:flex;gap:9px;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit">حفظ نتيجة الفحص</button>
            <a class="btn btn-outline" href="{{ route('inspections.index') }}">إلغاء</a>
        </div>
    </form>
</section>
@endsection
