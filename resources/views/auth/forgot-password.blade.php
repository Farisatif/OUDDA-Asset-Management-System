<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>استعادة كلمة المرور | عُدّة</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:22px;background:linear-gradient(145deg,#0c1729,#152943 58%,#101d31);font-family:"Segoe UI",Tahoma,Arial,sans-serif;color:#17243b}.shell{width:min(100%,430px)}.card{background:white;border-radius:20px;padding:28px;box-shadow:0 25px 80px #0005}.brand{color:#fff;text-align:center;font-weight:900;font-size:24px;margin-bottom:22px}.eyebrow{color:#168b83;font-size:11px;font-weight:800}.title{font-size:22px;margin:8px 0}.hint{font-size:12px;color:#748198;line-height:1.8}.control{width:100%;height:47px;border:1px solid #dfe5ec;border-radius:10px;padding:0 12px;font:inherit;margin:8px 0 16px}.button{height:46px;width:100%;border:0;border-radius:10px;background:#172b47;color:white;font-weight:800;font:inherit}.error{color:#b53f4b;font-size:11px}.status{background:#eefaf7;padding:12px;border-radius:9px;color:#176b5e;font-size:12px;margin:12px 0}.back{display:block;text-align:center;margin-top:18px;color:#168b83;font-size:12px;text-decoration:none}
    </style>
</head>
<body>
    <main class="shell">
        <div class="brand">عُدّة · OUDDA</div>
        <section class="card">
            <div class="eyebrow">استعادة الوصول</div><h1 class="title">نسيت كلمة المرور؟</h1>
            <p class="hint">أدخل البريد الإلكتروني المرتبط بحسابك. إذا كان الحساب مسجلاً وقادراً على استقبال الرسائل، فستصل إليه تعليمات إعادة التعيين.</p>
            @if(session('status'))<div class="status">{{ session('status') }}</div>@endif
            @if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <label for="email">البريد الإلكتروني</label>
                <input class="control" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                <button class="button" type="submit">إرسال تعليمات الاستعادة</button>
            </form>
            <a class="back" href="{{ route('login') }}">العودة إلى تسجيل الدخول</a>
        </section>
    </main>
</body>
</html>
