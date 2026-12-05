<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>تعيين كلمة مرور جديدة | عُدّة</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:22px;background:linear-gradient(145deg,#0c1729,#152943 58%,#101d31);font-family:"Segoe UI",Tahoma,Arial,sans-serif;color:#17243b}.shell{width:min(100%,430px)}.card{background:white;border-radius:20px;padding:28px;box-shadow:0 25px 80px #0005}.brand{color:#fff;text-align:center;font-weight:900;font-size:24px;margin-bottom:22px}.eyebrow{color:#168b83;font-size:11px;font-weight:800}.title{font-size:22px;margin:8px 0}.hint{font-size:12px;color:#748198;line-height:1.8}.control{width:100%;height:47px;border:1px solid #dfe5ec;border-radius:10px;padding:0 12px;font:inherit;margin:8px 0 14px}.button{height:46px;width:100%;border:0;border-radius:10px;background:#172b47;color:white;font-weight:800;font:inherit}.error{color:#b53f4b;font-size:11px}
    </style>
</head>
<body>
    <main class="shell">
        <div class="brand">عُدّة · OUDDA</div>
        <section class="card">
            <div class="eyebrow">استعادة آمنة</div><h1 class="title">تعيين كلمة مرور جديدة</h1>
            <p class="hint">أدخل كلمة مرور جديدة لحسابك، ولا تشارك رابط الاستعادة مع أي شخص.</p>
            @if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('password.updateRecovery') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label for="email">البريد الإلكتروني</label>
                <input class="control" id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required>
                <label for="password">كلمة المرور الجديدة</label>
                <input class="control" id="password" type="password" name="password" autocomplete="new-password" required>
                <label for="password_confirmation">تأكيد كلمة المرور</label>
                <input class="control" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
                <p class="hint">10 أحرف على الأقل، وتتضمن حروفاً وأرقاماً.</p>
                <button class="button" type="submit">حفظ كلمة المرور الجديدة</button>
            </form>
        </section>
    </main>
</body>
</html>
