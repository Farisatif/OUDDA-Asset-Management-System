@extends('layouts.app')

@section('title', 'تعديل دور | عُدّة')
@section('page-label', 'تعديل دور')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">إدارة الصلاحيات</div><h1 class="page-title">{{ $role->name }}</h1><p class="page-subtitle">تعديل الاسم والوصف والصلاحيات المرتبطة بالدور.</p></div>
    <a class="btn btn-outline" href="{{ route('roles.index') }}">العودة للأدوار</a>
</div>

<section class="card">
    <form method="POST" action="{{ route('roles.update', $role) }}">
        @csrf @method('PUT')
        <div class="form-grid">
            <div>
                <label for="name">اسم الدور <span style="color:#bd4d54">*</span></label>
                <input class="form-control" id="name" name="name" value="{{ old('name', $role->name) }}" required maxlength="255">
                @error('name')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div style="grid-column:1/-1">
                <label for="description">الوصف</label>
                <textarea class="form-control" id="description" name="description" rows="3">{{ old('description', $role->description) }}</textarea>
                @error('description')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="margin-top:24px">
            <div class="panel-head"><div><h2 class="panel-title">الصلاحيات الممنوحة</h2><div class="panel-note">{{ $role->permissions->count() }} صلاحية حالياً</div></div></div>
            @if(auth()->user()->hasPermission('PERMISSION_ASSIGN'))
                @foreach($permissionGroups as $group => $permissions)
                    <div style="padding:15px 0;border-top:1px solid var(--line)">
                        <h3 style="font-size:13px;margin:0 0 12px">{{ $group }}</h3>
                        <div class="form-grid">
                            @foreach($permissions as $permission)
                                <label style="display:flex;align-items:center;gap:8px;padding:9px;border:1px solid var(--line);border-radius:9px;font-weight:500">
                                    <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked(in_array($permission->id, old('permissions', $role->permissions->pluck('id')->all())))>
                                    <span dir="ltr" style="font-size:11px">{{ $permission->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                @error('permissions.*')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            @else
                <p class="form-hint">ليس لديك صلاحية تغيير الصلاحيات. ستتمكن من تعديل اسم الدور ووصفه فقط.</p>
                <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:10px">
                    @foreach($role->permissions as $permission)<span class="badge badge-info" dir="ltr">{{ $permission->name }}</span>@endforeach
                </div>
            @endif
        </div>
        <div style="display:flex;gap:9px;margin-top:20px;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit">حفظ التغييرات</button>
            <a class="btn btn-outline" href="{{ route('roles.index') }}">إلغاء</a>
        </div>
    </form>
</section>
@endsection
