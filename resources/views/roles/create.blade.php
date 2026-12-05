@extends('layouts.app')

@section('title', 'إنشاء دور | عُدّة')
@section('page-label', 'إنشاء دور وظيفي')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">إدارة الصلاحيات</div><h1 class="page-title">إنشاء دور وظيفي</h1><p class="page-subtitle">عرّف الدور ثم اختر الصلاحيات المناسبة من كتالوج الـSRS المعتمد.</p></div>
    <a class="btn btn-outline" href="{{ route('roles.index') }}">العودة للأدوار</a>
</div>

<section class="card">
    <form method="POST" action="{{ route('roles.store') }}">
        @csrf
        <div class="form-grid">
            <div>
                <label for="name">اسم الدور <span style="color:#bd4d54">*</span></label>
                <input class="form-control" id="name" name="name" value="{{ old('name') }}" required maxlength="255">
                @error('name')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div style="grid-column:1/-1">
                <label for="description">الوصف</label>
                <textarea class="form-control" id="description" name="description" rows="3">{{ old('description') }}</textarea>
                @error('description')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="margin-top:24px">
            <div class="panel-head"><div><h2 class="panel-title">الصلاحيات</h2><div class="panel-note">لم يتم اختيار صلاحيات بشكل افتراضي للدور الجديد.</div></div></div>
            @foreach($permissionGroups as $group => $permissions)
                <div style="padding:15px 0;border-top:1px solid var(--line)">
                    <h3 style="font-size:13px;margin:0 0 12px">{{ $group }}</h3>
                    <div class="form-grid">
                        @foreach($permissions as $permission)
                            <label style="display:flex;align-items:center;gap:8px;padding:9px;border:1px solid var(--line);border-radius:9px;font-weight:500">
                                <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked(in_array($permission->id, old('permissions', [])))>
                                <span dir="ltr" style="font-size:11px">{{ $permission->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
            @error('permissions.*')<small style="color:#bd4d54">{{ $message }}</small>@enderror
        </div>
        <div style="display:flex;gap:9px;margin-top:20px;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit">إنشاء الدور وحفظ صلاحياته</button>
            <a class="btn btn-outline" href="{{ route('roles.index') }}">إلغاء</a>
        </div>
    </form>
</section>
@endsection
