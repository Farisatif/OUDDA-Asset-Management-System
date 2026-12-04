@extends('layouts.app')

@section('title', 'طلب استعارة جديد | عُدّة')
@section('page-label', 'طلب استعارة')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">الاستعارة والإرجاع</div><h1 class="page-title">إنشاء طلب استعارة</h1><p class="page-subtitle">قدّم طلباً لأصل متاح وحدد فترة الاستعارة والغرض منها. يخضع الطلب للاعتماد قبل التسليم.</p></div>
    <a class="btn btn-outline" href="{{ route('borrowings.index') }}">العودة للاستعارات</a>
</div>
@if($assets->isEmpty())
    <section class="card" style="border-right:4px solid #c6a66b;margin-bottom:16px">
        <h2 class="panel-title">لا توجد أصول متاحة للاستعارة</h2><p class="panel-note">لا يعرض النموذج إلا الأصول المتاحة حالياً.</p>
        <a class="btn btn-outline" style="margin-top:12px" href="{{ route('assets.index') }}">مراجعة سجل الأصول</a>
    </section>
@endif
<section class="card" style="max-width:900px">
    <form method="POST" action="{{ route('borrowings.store') }}">
        @csrf
        <div class="form-grid">
            <div style="grid-column:1/-1">
                <label for="asset_id">الأصل المطلوب <span style="color:#bd4d54">*</span></label>
                <select class="form-control" id="asset_id" name="asset_id" required @disabled($assets->isEmpty())>
                    <option value="">اختر الأصل المتاح</option>
                    @foreach($assets as $asset)<option value="{{ $asset->id }}" @selected(old('asset_id') == $asset->id)>{{ $asset->asset_tag }} — {{ $asset->name }}</option>@endforeach
                </select>
                @error('asset_id')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="start_date">تاريخ بدء الاستعارة <span style="color:#bd4d54">*</span></label>
                <input class="form-control" type="datetime-local" id="start_date" name="start_date" value="{{ old('start_date') }}" required>
                @error('start_date')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="due_date">تاريخ الإرجاع المتوقع <span style="color:#bd4d54">*</span></label>
                <input class="form-control" type="datetime-local" id="due_date" name="due_date" value="{{ old('due_date') }}" required>
                @error('due_date')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div style="grid-column:1/-1">
                <label for="purpose">الغرض من الاستعارة</label><textarea class="form-control" id="purpose" name="purpose" rows="3" maxlength="5000">{{ old('purpose') }}</textarea>
                @error('purpose')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div style="grid-column:1/-1">
                <label for="notes">ملاحظات إضافية</label><textarea class="form-control" id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea>
                @error('notes')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
        </div>
        <div style="margin-top:22px;display:flex;gap:9px;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit" @disabled($assets->isEmpty())>إرسال طلب الاستعارة</button>
            <a class="btn btn-outline" href="{{ route('borrowings.index') }}">إلغاء</a>
        </div>
    </form>
</section>
@endsection
