@extends('layouts.app')

@section('title', 'تغيير كلمة المرور | عُدّة')
@section('page-label', 'تغيير كلمة المرور')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">إعدادات الحساب</div><h1 class="page-title">تغيير كلمة المرور</h1><p class="page-subtitle">أدخل كلمة المرور الحالية ثم اختر كلمة مرور جديدة قوية.</p></div>
</div>
@if(session('success'))
    <div class="card" style="border-right:4px solid #168b83;margin-bottom:14px;color:#176b5e">{{ session('success') }}</div>
@endif
<section class="card" style="max-width:700px">
    <form method="POST" action="{{ route('password.update') }}">
        @csrf @method('PUT')
        <div style="display:grid;gap:15px">
            <div>
                <label for="current_password">كلمة المرور الحالية</label>
                <input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                @error('current_password')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="password">كلمة المرور الجديدة</label>
                <input class="form-control" type="password" id="password" name="password" autocomplete="new-password" required>
                <small class="form-hint">10 أحرف على الأقل، وتحتوي على حروف وأرقام.</small>
                @error('password')<small style="color:#bd4d54">{{ $message }}</small>@enderror
            </div>
            <div>
                <label for="password_confirmation">تأكيد كلمة المرور الجديدة</label>
                <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
            </div>
        </div>
        <div style="margin-top:20px"><button class="btn btn-primary" type="submit">تحديث كلمة المرور</button></div>
    </form>
</section>
@endsection
