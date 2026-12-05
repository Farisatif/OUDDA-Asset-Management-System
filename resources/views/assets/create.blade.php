@extends('layouts.app')

@section('title', 'إضافة أصل جديد | عُدّة')
@section('page-label', 'إضافة أصل')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">سجل الأصول</div><h1 class="page-title">إضافة أصل جديد</h1><p class="page-subtitle">أدخل بيانات الأصل الأساسية والتشغيلية والإدارية كما تحددها متطلبات سجل الأصل.</p></div>
    <a class="btn btn-outline" href="{{ route('assets.index') }}">العودة لسجل الأصول</a>
</div>

@if($categories->isEmpty())
    <section class="card" style="border-right:4px solid #c6a66b;margin-bottom:16px">
        <h2 class="panel-title">يلزم إنشاء تصنيف أولاً</h2>
        <p class="panel-note">لا يمكن تسجيل أصل دون تصنيف. أضف التصنيف الذي تعتمده مؤسستك، ثم ارجع إلى هذه الصفحة.</p>
        <a class="btn btn-primary" style="margin-top:12px" href="{{ route('categories.create') }}">إضافة تصنيف الآن</a>
    </section>
@endif

<section class="card" style="max-width:1050px">
    <form method="POST" action="{{ route('assets.store') }}">
        @csrf
        <h2 class="panel-title" style="margin-bottom:16px">البيانات التعريفية</h2>
        <div class="form-grid">
            <div>
                <label for="name">اسم الأصل <span style="color:#bd4d54">*</span></label>
                <input class="form-control" id="name" name="name" value="{{ old('name') }}" maxlength="255" required>
                @error('name')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="asset_tag">رمز الأصل الفريد <span style="color:#bd4d54">*</span></label>
                <input class="form-control" id="asset_tag" name="asset_tag" value="{{ old('asset_tag') }}" maxlength="100" required placeholder="مثال: AST-0001">
                @error('asset_tag')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="category_id">التصنيف <span style="color:#bd4d54">*</span></label>
                <select class="form-control" id="category_id" name="category_id" required @disabled($categories->isEmpty())>
                    <option value="">اختر تصنيفاً</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id')<small style="color:#bd4d54">{{ $message }}</small>@enderror
                <a href="{{ route('categories.create') }}" style="display:inline-block;margin-top:6px;color:#168b83;font-size:11px">＋ إدارة التصنيفات وإضافة تصنيف</a>
            </div>
            <div>
                <label for="location_id">الموقع الحالي</label>
                <select class="form-control" id="location_id" name="location_id">
                    <option value="">غير محدد</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}" @selected(old('location_id') == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </select>
                @error('location_id')<small style="color:#bd4d54">{{ $message }}</small>@enderror
                <a href="{{ route('locations.create') }}" style="display:inline-block;margin-top:6px;color:#168b83;font-size:11px">＋ إضافة موقع جديد</a>
            </div>
            <div style="grid-column:1/-1">
                <label for="description">وصف الأصل</label>
                <textarea class="form-control" id="description" name="description" rows="3">{{ old('description') }}</textarea>
                @error('description')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="height:1px;background:var(--line);margin:22px 0"></div>
        <h2 class="panel-title" style="margin-bottom:16px">البيانات الفنية والتجارية</h2>
        <div class="form-grid">
            <div>
                <label for="serial_number">الرقم التسلسلي</label>
                <input class="form-control" id="serial_number" name="serial_number" value="{{ old('serial_number') }}" maxlength="255">
                @error('serial_number')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="manufacturer">الشركة المصنعة</label>
                <input class="form-control" id="manufacturer" name="manufacturer" value="{{ old('manufacturer') }}" maxlength="255">
                @error('manufacturer')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="model">الطراز</label>
                <input class="form-control" id="model" name="model" value="{{ old('model') }}" maxlength="255">
                @error('model')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="purchase_date">تاريخ الشراء</label>
                <input class="form-control" type="date" id="purchase_date" name="purchase_date" value="{{ old('purchase_date') }}">
                @error('purchase_date')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="purchase_cost">القيمة أو تكلفة الشراء</label>
                <input class="form-control" type="number" min="0" step="0.01" id="purchase_cost" name="purchase_cost" value="{{ old('purchase_cost') }}">
                @error('purchase_cost')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="purchase_currency">رمز العملة (ISO)</label>
                <input class="form-control" id="purchase_currency" name="purchase_currency" value="{{ old('purchase_currency') }}" maxlength="3" minlength="3" pattern="[A-Z]{3}" placeholder="مثال: USD">
                <small class="form-hint">أدخل رمز العملة من ثلاثة أحرف كبيرة عند تسجيل التكلفة.</small>
                @error('purchase_currency')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="height:1px;background:var(--line);margin:22px 0"></div>
        <h2 class="panel-title" style="margin-bottom:16px">الحالة التشغيلية والإدارية</h2>
        <div class="form-grid">
            <div>
                <label for="status">الحالة التشغيلية <span style="color:#bd4d54">*</span></label>
                <select class="form-control" id="status" name="status" required>
                    <option value="available" @selected(old('status','available') === 'available')>متاح</option>
                    <option value="borrowed" @selected(old('status') === 'borrowed')>مستعار</option>
                    <option value="maintenance" @selected(old('status') === 'maintenance')>تحت الصيانة</option>
                    <option value="damaged" @selected(old('status') === 'damaged')>تالف</option>
                    <option value="retired" @selected(old('status') === 'retired')>خارج الخدمة</option>
                </select>
                @error('status')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="condition_status">الحالة الفنية <span style="color:#bd4d54">*</span></label>
                <select class="form-control" id="condition_status" name="condition_status" required>
                    <option value="excellent" @selected(old('condition_status') === 'excellent')>ممتاز</option>
                    <option value="good" @selected(old('condition_status','good') === 'good')>جيد</option>
                    <option value="fair" @selected(old('condition_status') === 'fair')>متوسط</option>
                    <option value="poor" @selected(old('condition_status') === 'poor')>ضعيف</option>
                    <option value="damaged" @selected(old('condition_status') === 'damaged')>تالف</option>
                </select>
                @error('condition_status')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="administrative_status">الحالة الإدارية</label>
                <input class="form-control" id="administrative_status" name="administrative_status" value="{{ old('administrative_status') }}" maxlength="100" placeholder="أدخل الحالة الإدارية المعتمدة">
                @error('administrative_status')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div style="grid-column:1/-1">
                <label for="notes">ملاحظات</label>
                <textarea class="form-control" id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>
                @error('notes')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="display:flex;gap:9px;margin-top:24px;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit" @disabled($categories->isEmpty())>حفظ الأصل</button>
            <a class="btn btn-outline" href="{{ route('assets.index') }}">إلغاء</a>
        </div>
    </form>
</section>
@endsection
