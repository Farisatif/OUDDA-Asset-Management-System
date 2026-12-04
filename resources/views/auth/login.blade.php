<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>تسجيل الدخول | عُدّة OUDDA</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:22px;background:radial-gradient(circle at 15% 15%,#27466b 0,transparent 34%),linear-gradient(145deg,#0c1729,#152943 58%,#101d31);font-family:"Segoe UI",Tahoma,Arial,sans-serif;color:#17243b}
        .login-shell{width:min(100%,430px)}.brand{display:flex;align-items:center;justify-content:center;gap:13px;color:white;margin-bottom:24px}.mark{width:49px;height:49px;border:1px solid #c6a66b;border-radius:15px;display:grid;place-items:center;color:#e4c48a;font-size:25px;font-weight:900;background:#ffffff0c}.brand-name{font-size:24px;font-weight:900}.brand-sub{font-size:10px;color:#aebbd0;letter-spacing:1.4px}
        .card{background:#fff;border-radius:22px;padding:30px;box-shadow:0 25px 80px #0005}.eyebrow{font-size:11px;font-weight:800;color:#168b83;letter-spacing:.6px}.title{margin:7px 0 6px;font-size:23px;color:#15263e}.hint{font-size:12px;color:#748198;line-height:1.8;margin:0 0 22px}label{display:block;font-size:12px;font-weight:800;margin:15px 0 7px}.control{width:100%;height:47px;border:1px solid #dfe5ec;border-radius:11px;padding:0 13px;font:inherit;outline:0;background:#fbfcfd}.control:focus{border-color:#168b83;box-shadow:0 0 0 3px #168b8318}.button{margin-top:21px;width:100%;height:48px;border:0;border-radius:11px;background:#172b47;color:white;font:inherit;font-weight:800}.button:hover{background:#224263}.error{color:#b53f4b;font-size:11px;margin-top:6px}.alert{padding:11px 13px;background:#fff2f1;border:1px solid #f2d1ce;border-radius:10px;color:#a33c44;font-size:12px;margin-bottom:15px}.success{padding:11px 13px;background:#eefaf7;border:1px solid #ccebe3;border-radius:10px;color:#176b5e;font-size:12px;margin-bottom:15px}.foot{text-align:center;color:#9aabc0;font-size:10px;margin-top:18px}
    </style>
</head>
<body>
    <main class="login-shell">
        <div class="brand"><div class="mark">ع</div><div><div class="brand-name">عُدّة</div><div class="brand-sub">OUDDA · ASSET MANAGEMENT</div></div></div>
        <section class="card">
            <div class="eyebrow">مساحة العمل المؤسسية</div>
            <h1 class="title">تسجيل الدخول</h1>
            <p class="hint">استخدم بيانات الحساب التي أنشأها مدير النظام للوصول إلى وحدات عُدّة المصرح بها.</p>
            @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="alert">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <label for="email">البريد الإلكتروني</label>
                <input class="control" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                <label for="password">كلمة المرور</label>
                <input class="control" type="password" id="password" name="password" autocomplete="current-password" required>
                <label style="display:flex;align-items:center;gap:8px;font-weight:500"><input type="checkbox" name="remember" value="1"> تذكرني على هذا الجهاز</label>
                <button class="button" type="submit">دخول آمن إلى النظام</button>
            </form>
            <a href="{{ route('password.request') }}" style="display:block;text-align:center;margin-top:15px;color:#168b83;font-size:12px;text-decoration:none">نسيت كلمة المرور؟ استعادة الوصول</a>
        </section>
        <div class="foot">نظام إدارة دورة حياة الأصول والمعدات · OUDDA</div>
    </main>
</body>
</html>
