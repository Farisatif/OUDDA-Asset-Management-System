@extends('layouts.app')

@section('title', 'تعديل مستخدم | عُدّة')
@section('page-label', 'تعديل مستخدم')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">إدارة الحسابات</div><h1 class="page-title">تعديل حساب المستخدم</h1><p class="page-subtitle">{{ $user->name }} · {{ $user->email }}</p></div>
    <a class="btn btn-outline" href="{{ route('users.index') }}">العودة للمستخدمين</a>
</div>

<section class="card" style="max-width:900px">
    <form method="POST" action="{{ route('users.update', $user) }}">
        @csrf @method('PUT')
        <div class="form-grid">
            <div>
                <label for="name">الاسم الكامل</label>
                <input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required>
                @error('name')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="email">البريد الإلكتروني</label>
                <input class="form-control" type="email" id="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" required>
                @error('email')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="phone">رقم الهاتف</label>
                <input class="form-control" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="50">
                @error('phone')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="account_status">حالة الحساب</label>
                <select class="form-control" id="account_status" name="account_status" required>
                    @foreach(['active'=>'نشط','inactive'=>'غير نشط','suspended'=>'موقوف مؤقتاً','locked'=>'مقفل','pending'=>'بانتظار التفعيل'] as $key=>$label)
                        <option value="{{ $key }}" @selected(old('account_status', $user->account_status) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('account_status')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>

            @if(auth()->user()->hasPermission('ACCOUNTASSIGNROLE'))
                <div style="grid-column:1/-1">
                    <label>الأدوار الممنوحة</label>
                    <div class="form-grid">
                        @foreach($roles as $role)
                            <label style="display:flex;align-items:center;gap:9px;padding:10px;border:1px solid var(--line);border-radius:10px;font-weight:500">
                                <input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id, old('roles', $user->roles->pluck('id')->all())))>
                                {{ $role->name }}
                            </label>
                        @endforeach
                    </div>
                    @error('roles')<small style="color:#bd4d54">{{ $message }}</small>@enderror
                    @error('roles.*')<small style="color:#bd4d54">{{ $message }}</small>@enderror
                </div>
            @else
                <div style="grid-column:1/-1"><label>الأدوار الحالية</label><p class="form-hint">{{ $user->roles->pluck('name')->join('، ') ?: 'بدون دور' }} · ليس لديك صلاحية تعديل الأدوار.</p></div>
            @endif
        </div>
        <div style="display:flex;gap:9px;margin-top:22px;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit">حفظ التعديلات</button>
            <a class="btn btn-outline" href="{{ route('users.index') }}">إلغاء</a>
        </div>
    </form>
</section>
@endsection
