@extends('layouts.app')

@section('title', 'تعديل الأصل | عُدّة')
@section('page-label', 'تعديل الأصل')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">سجل الأصول</div><h1 class="page-title">تعديل بيانات الأصل</h1><p class="page-subtitle">{{ $asset->asset_tag }} · {{ $asset->name }}</p></div>
    <a class="btn btn-outline" href="{{ route('assets.show', $asset) }}">العودة لملف الأصل</a>
</div>

<section class="card" style="max-width:1050px">
    <form method="POST" action="{{ route('assets.update', $asset) }}">
        @csrf @method('PUT')
        <h2 class="panel-title" style="margin-bottom:16px">البيانات التعريفية</h2>
        <div class="form-grid">
            <div>
                <label for="name">اسم الأصل <span style="color:#bd4d54">*</span></label>
                <input class="form-control" id="name" name="name" value="{{ old('name', $asset->name) }}" maxlength="255" required>
                @error('name')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="asset_tag">رمز الأصل الفريد <span style="color:#bd4d54">*</span></label>
                <input class="form-control" id="asset_tag" name="asset_tag" value="{{ old('asset_tag', $asset->asset_tag) }}" maxlength="100" required>
                @error('asset_tag')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="category_id">التصنيف <span style="color:#bd4d54">*</span></label>
                <select class="form-control" id="category_id" name="category_id" required>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $asset->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                    @if(!$categories->contains('id', $asset->category_id))
                        <option value="{{ $asset->category_id }}" selected>{{ $asset->category?->name ?? 'التصنيف الحالي غير نشط' }}</option>
                    @endif
                </select>
                @error('category_id')<small style="color:#bd4d54">{{ $message }}</small>@enderror
                <a href="{{ route('categories.create') }}" style="display:inline-block;margin-top:6px;color:#168b83;font-size:11px">＋ إضافة تصنيف</a>
            </div>
            <div>
                <label for="location_id">الموقع الحالي</label>
                <select class="form-control" id="location_id" name="location_id">
                    <option value="">غير محدد</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}" @selected(old('location_id', $asset->location_id) == $location->id)>{{ $location->name }}</option>
                    @endforeach
                    @if($asset->location_id && !$locations->contains('id', $asset->location_id))
                        <option value="{{ $asset->location_id }}" selected>{{ $asset->location?->name ?? 'الموقع الحالي غير نشط' }}</option>
                    @endif
                </select>
                @error('location_id')<small style="color:#bd4d54">{{ $message }}</small>@enderror
                <a href="{{ route('locations.create') }}" style="display:inline-block;margin-top:6px;color:#168b83;font-size:11px">＋ إضافة موقع</a>
            </div>
            <div style="grid-column:1/-1">
                <label for="description">وصف الأصل</label>
                <textarea class="form-control" id="description" name="description" rows="3">{{ old('description', $asset->description) }}</textarea>
                @error('description')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="height:1px;background:var(--line);margin:22px 0"></div>
        <h2 class="panel-title" style="margin-bottom:16px">البيانات الفنية والتجارية</h2>
        <div class="form-grid">
            <div>
                <label for="serial_number">الرقم التسلسلي</label>
                <input class="form-control" id="serial_number" name="serial_number" value="{{ old('serial_number', $asset->serial_number) }}" maxlength="255">
                @error('serial_number')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="manufacturer">الشركة المصنعة</label>
                <input class="form-control" id="manufacturer" name="manufacturer" value="{{ old('manufacturer', $asset->manufacturer) }}" maxlength="255">
                @error('manufacturer')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="model">الطراز</label>
                <input class="form-control" id="model" name="model" value="{{ old('model', $asset->model) }}" maxlength="255">
                @error('model')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="purchase_date">تاريخ الشراء</label>
                <input class="form-control" type="date" id="purchase_date" name="purchase_date" value="{{ old('purchase_date', $asset->purchase_date?->format('Y-m-d')) }}">
                @error('purchase_date')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="purchase_cost">القيمة أو تكلفة الشراء</label>
                <input class="form-control" type="number" min="0" step="0.01" id="purchase_cost" name="purchase_cost" value="{{ old('purchase_cost', $asset->purchase_cost) }}">
                @error('purchase_cost')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="purchase_currency">رمز العملة (ISO)</label>
                <input class="form-control" id="purchase_currency" name="purchase_currency" value="{{ old('purchase_currency', $asset->purchase_currency) }}" maxlength="3" minlength="3" pattern="[A-Z]{3}" placeholder="مثال: USD">
                @error('purchase_currency')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="height:1px;background:var(--line);margin:22px 0"></div>
        <h2 class="panel-title" style="margin-bottom:16px">الحالة التشغيلية والإدارية</h2>
        <div class="form-grid">
            <div>
                <label for="status">الحالة التشغيلية</label>
                <select class="form-control" id="status" name="status" required>
                    @foreach(['available'=>'متاح','borrowed'=>'مستعار','maintenance'=>'تحت الصيانة','damaged'=>'تالف','retired'=>'خارج الخدمة'] as $key=>$label)
                        <option value="{{ $key }}" @selected(old('status', $asset->status) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="condition_status">الحالة الفنية</label>
                <select class="form-control" id="condition_status" name="condition_status" required>
                    @foreach(['excellent'=>'ممتاز','good'=>'جيد','fair'=>'متوسط','poor'=>'ضعيف','damaged'=>'تالف'] as $key=>$label)
                        <option value="{{ $key }}" @selected(old('condition_status', $asset->condition_status) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('condition_status')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="administrative_status">الحالة الإدارية</label>
                <input class="form-control" id="administrative_status" name="administrative_status" value="{{ old('administrative_status', $asset->administrative_status) }}" maxlength="100">
                @error('administrative_status')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div style="grid-column:1/-1">
                <label for="notes">ملاحظات</label>
                <textarea class="form-control" id="notes" name="notes" rows="3">{{ old('notes', $asset->notes) }}</textarea>
                @error('notes')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="display:flex;gap:9px;margin-top:24px;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit">حفظ التعديلات</button>
            <a class="btn btn-outline" href="{{ route('assets.show', $asset) }}">إلغاء</a>
        </div>
    </form>
</section>
@endsection
