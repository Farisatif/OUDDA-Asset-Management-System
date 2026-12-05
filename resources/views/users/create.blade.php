@extends('layouts.app')

@section('title', 'إنشاء مستخدم | عُدّة')
@section('page-label', 'إنشاء مستخدم')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">إدارة الحسابات</div><h1 class="page-title">إنشاء حساب مستخدم</h1><p class="page-subtitle">أدخل بيانات الحساب، وحدد حالة الحساب والأدوار الممنوحة له.</p></div>
    <a class="btn btn-outline" href="{{ route('users.index') }}">العودة للمستخدمين</a>
</div>

<section class="card" style="max-width:900px">
    <form method="POST" action="{{ route('users.store') }}">
        @csrf
        <div class="form-grid">
            <div>
                <label for="name">الاسم الكامل <span style="color:#bd4d54">*</span></label>
                <input class="form-control" id="name" name="name" value="{{ old('name') }}" maxlength="255" required>
                @error('name')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="email">البريد الإلكتروني <span style="color:#bd4d54">*</span></label>
                <input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}" maxlength="255" required>
                @error('email')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="phone">رقم الهاتف</label>
                <input class="form-control" id="phone" name="phone" value="{{ old('phone') }}" maxlength="50">
                @error('phone')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="account_status">حالة الحساب</label>
                <select class="form-control" id="account_status" name="account_status" required>
                    @foreach(['active'=>'نشط','inactive'=>'غير نشط','suspended'=>'موقوف مؤقتاً','locked'=>'مقفل','pending'=>'بانتظار التفعيل'] as $key=>$label)
                        <option value="{{ $key }}" @selected(old('account_status','active') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('account_status')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div style="grid-column:1/-1">
                <label>الأدوار الممنوحة <span style="color:#bd4d54">*</span></label>
                <div class="form-grid">
                    @foreach($roles as $role)
                        <label style="display:flex;align-items:center;gap:9px;padding:10px;border:1px solid var(--line);border-radius:10px;font-weight:500">
                            <input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id, old('roles', [])))>
                            {{ $role->name }}
                        </label>
                    @endforeach
                </div>
                @error('roles')<small style="color:#bd4d54">{{ $message }}</small>@enderror
                @error('roles.*')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="password">كلمة المرور المؤقتة <span style="color:#bd4d54">*</span></label>
                <input class="form-control" type="password" id="password" name="password" autocomplete="new-password" required>
                <small class="form-hint">10 أحرف على الأقل، تتضمن حروفاً وأرقاماً.</small>
                @error('password')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="password_confirmation">تأكيد كلمة المرور <span style="color:#bd4d54">*</span></label>
                <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
            </div>
        </div>
        <div style="display:flex;gap:9px;margin-top:22px;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit">إنشاء الحساب</button>
            <a class="btn btn-outline" href="{{ route('users.index') }}">إلغاء</a>
        </div>
    </form>
</section>
@endsection
