<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'عُدّة | OUDDA')</title>
    <style>
        :root{--ink:#17243b;--navy:#111f38;--navy-2:#192b49;--blue:#315b8a;--teal:#168b83;--gold:#c6a66b;--paper:#f4f6f9;--white:#fff;--muted:#78869a;--line:#e7ebf0;--success:#18866d;--warning:#b7791f;--danger:#bd4d54;--shadow:0 12px 32px rgba(21,38,63,.06);--radius:15px}
        *{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:var(--paper);color:var(--ink);font-family:"Noto Sans Arabic","Segoe UI",Tahoma,Arial,sans-serif;font-size:14px;line-height:1.65}a{color:inherit;text-decoration:none}button,input,select,textarea{font:inherit}button{cursor:pointer}
        .app-shell{min-height:100vh}.sidebar{position:fixed;inset:0 0 0 auto;width:278px;background:linear-gradient(180deg,var(--navy),#0d192d);color:#e9eef6;z-index:50;display:flex;flex-direction:column;overflow-y:auto;transition:transform .25s ease;border-left:1px solid rgba(255,255,255,.06)}
        .brand{padding:25px 23px 21px;border-bottom:1px solid rgba(255,255,255,.09);display:flex;align-items:center;gap:13px}.brand-mark{width:46px;height:46px;border:1px solid rgba(198,166,107,.65);border-radius:13px;display:grid;place-items:center;color:#e5c58c;font-weight:900;font-size:23px;background:rgba(198,166,107,.08)}.brand-name{font-size:20px;font-weight:800;letter-spacing:.2px;color:#fff}.brand-sub{font-size:10px;color:#aebbd0;letter-spacing:1.2px}
        .side-scroll{padding:15px 13px 25px;flex:1}.nav-caption{padding:14px 13px 7px;color:#8293ad;font-size:10px;font-weight:800;letter-spacing:.7px}.nav-link{display:flex;align-items:center;gap:12px;padding:10px 13px;border-radius:10px;color:#c5d0df;margin:3px 0;font-size:13px;transition:.18s}.nav-link:hover{background:rgba(255,255,255,.07);color:#fff}.nav-link.active{background:linear-gradient(90deg,rgba(22,139,131,.25),rgba(49,91,138,.35));color:#fff;box-shadow:inset -3px 0 var(--gold)}.nav-icon{width:20px;text-align:center;color:#9eb1ca;font-size:15px}.nav-link.active .nav-icon{color:#e4c48a}.side-foot{padding:15px 18px;border-top:1px solid rgba(255,255,255,.09);color:#8fa0b8;font-size:11px}
        .main-area{min-height:100vh;margin-right:278px;display:flex;flex-direction:column;min-width:0}.topbar{height:76px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 30px;position:sticky;top:0;z-index:30}.topbar-start,.topbar-end{display:flex;align-items:center;gap:17px}.crumb{color:var(--muted);font-size:12px}.crumb strong{color:var(--ink);font-size:14px}.icon-btn{width:39px;height:39px;border:1px solid var(--line);background:#fff;border-radius:11px;color:#5b6a80;display:grid;place-items:center;position:relative}.icon-btn:hover{background:#f7f9fb}.notification-dot{position:absolute;top:7px;left:7px;width:7px;height:7px;border-radius:50%;background:#c65a5f;border:1px solid white}.top-search{width:min(300px,32vw);height:39px;border:1px solid var(--line);background:#f8fafc;border-radius:11px;padding:0 13px;outline:none}.top-search:focus{border-color:#9bb3c9;background:#fff}.user-menu{display:flex;align-items:center;gap:10px}.avatar{width:38px;height:38px;border-radius:12px;background:#e8eef4;color:#294766;display:grid;place-items:center;font-weight:800}.user-name{font-size:12px;font-weight:800}.user-role{font-size:10px;color:var(--muted)}
        .content{padding:29px 32px 40px;width:100%;max-width:1600px;margin:0 auto;flex:1}.page-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;margin-bottom:24px;flex-wrap:wrap}.page-title{margin:0;color:#172a45;font-size:25px;font-weight:850;letter-spacing:-.4px}.page-subtitle{margin:6px 0 0;color:var(--muted);font-size:12px}.eyebrow{font-size:10px;color:var(--teal);font-weight:800;letter-spacing:.8px;margin-bottom:5px}
        .card,.panel{background:#fff;border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow)}.card{padding:21px}.panel-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:17px}.panel-title{margin:0;font-size:15px;font-weight:800;color:#20334f}.panel-note{color:var(--muted);font-size:11px}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:1px solid transparent;border-radius:10px;padding:10px 16px;background:var(--navy-2);color:#fff;font-weight:700;font-size:12px;transition:.18s}.btn:hover{background:#243e63;transform:translateY(-1px)}.btn-primary{background:var(--teal)}.btn-primary:hover{background:#11766f}.btn-outline{background:#fff;color:#42536a;border-color:var(--line)}.btn-outline:hover{background:#f7f9fb}.btn-gold{background:#f5efe4;color:#795c2e;border-color:#eadcc3}.btn-danger{background:#fff3f3;color:var(--danger);border-color:#f2d6d8}
        .stats-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px;margin-bottom:21px}.stat-card{padding:19px;background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);position:relative;overflow:hidden}.stat-card:after{content:"";position:absolute;inset:0 0 0 auto;width:3px;background:var(--accent,var(--teal))}.stat-label{color:var(--muted);font-size:11px;font-weight:700}.stat-value{font-size:27px;line-height:1.3;font-weight:850;color:#1b2d47;margin:8px 0 4px;font-variant-numeric:tabular-nums}.stat-foot{font-size:10px;color:#8a96a7}.stat-symbol{position:absolute;left:17px;top:17px;width:35px;height:35px;border-radius:11px;background:#f1f5f8;color:var(--accent,var(--teal));display:grid;place-items:center;font-size:16px}
        .table-wrap{overflow-x:auto}table{width:100%;border-collapse:separate;border-spacing:0;white-space:nowrap}thead th{text-align:right;padding:13px 14px;background:#f7f9fb;color:#65748a;font-size:10px;font-weight:800;border-bottom:1px solid var(--line)}thead th:first-child{border-radius:0 9px 0 0}thead th:last-child{border-radius:9px 0 0 0}tbody td{padding:14px;border-bottom:1px solid #edf0f4;color:#3d4e65;font-size:12px}tbody tr:last-child td{border-bottom:0}tbody tr:hover{background:#fbfcfd}.table-primary{font-weight:800;color:#233953}.table-secondary{font-size:10px;color:#8b97a7;margin-top:2px}
        .badge{display:inline-flex;align-items:center;gap:5px;border-radius:20px;padding:4px 9px;font-size:10px;font-weight:800;background:#eef2f6;color:#5f6d80}.badge:before{content:"";width:5px;height:5px;border-radius:50%;background:currentColor}.badge-success{background:#e9f6f1;color:#16765f}.badge-warning{background:#fff5e5;color:#9a681d}.badge-danger{background:#fff0f0;color:#b34a52}.badge-info{background:#edf3fa;color:#42678e}.badge-muted{background:#f0f2f5;color:#707b89}
        .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.form-group{display:flex;flex-direction:column;gap:7px}.form-group.full{grid-column:1/-1}.form-label{font-size:11px;font-weight:800;color:#3d4e65}.form-control{width:100%;min-height:43px;padding:10px 12px;border:1px solid #dfe5ec;border-radius:9px;background:#fff;color:#263a54;outline:none}.form-control:focus{border-color:#8ca9c0;box-shadow:0 0 0 3px rgba(49,91,138,.08)}textarea.form-control{min-height:105px;resize:vertical}.form-hint{font-size:10px;color:#8b97a7}.field-error{font-size:10px;color:var(--danger)}
        .toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:17px}.toolbar-filters{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.toolbar .form-control{min-height:39px;width:auto;min-width:145px;font-size:11px}.empty-state{text-align:center;padding:42px 20px;color:var(--muted)}.empty-icon{width:54px;height:54px;border-radius:16px;background:#f0f4f7;color:#71869d;display:grid;place-items:center;margin:0 auto 12px;font-size:21px}.empty-title{color:#354b65;font-weight:800;margin-bottom:4px}.empty-copy{font-size:11px}
        .dashboard-grid{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(270px,1fr);gap:18px}.quick-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.quick-link{display:flex;align-items:center;gap:11px;padding:13px;border:1px solid var(--line);border-radius:11px;transition:.18s}.quick-link:hover{border-color:#b6c8d8;background:#f9fbfc}.quick-icon{width:36px;height:36px;border-radius:10px;background:#eef4f5;color:var(--teal);display:grid;place-items:center}.quick-title{font-size:11px;font-weight:800;color:#344a64}.quick-desc{font-size:9px;color:var(--muted)}.activity-row{display:flex;gap:11px;padding:12px 0;border-bottom:1px solid #eef1f4}.activity-row:last-child{border:0}.activity-mark{width:30px;height:30px;flex:none;border-radius:9px;background:#f0f4f7;display:grid;place-items:center;color:#55718e}.activity-text{font-size:11px;color:#43536a}.activity-time{font-size:9px;color:#98a2af;margin-top:3px}
        .footer{padding:18px 32px;color:#98a2af;font-size:10px;border-top:1px solid var(--line);background:#fff;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap}.mobile-menu{display:none}.sidebar-backdrop{display:none}
        @media(max-width:1100px){.stats-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.content{padding:24px 22px}.topbar{padding:0 22px}}
        @media(max-width:760px){.sidebar{transform:translateX(100%);width:290px}.sidebar.open{transform:translateX(0)}.sidebar-backdrop.show{display:block;position:fixed;inset:0;background:rgba(10,20,35,.45);z-index:45}.main-area{margin-right:0}.mobile-menu{display:grid}.topbar{height:65px;padding:0 14px}.top-search{display:none}.topbar-start{gap:10px}.user-name,.user-role{display:none}.content{padding:20px 14px 30px}.page-title{font-size:21px}.dashboard-grid{grid-template-columns:1fr}.footer{padding:15px}.form-grid{grid-template-columns:1fr}.form-group.full{grid-column:auto}}
        @media(max-width:430px){.stats-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.stat-card{padding:14px}.stat-value{font-size:23px}.stat-symbol{left:10px;top:12px;width:29px;height:29px}.quick-grid{grid-template-columns:1fr}.card{padding:15px}}
    </style>
    @stack('styles')
</head>
<body>
<div class="app-shell">
    <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar()"></div>
    @include('partials.sidebar')
    <div class="main-area">
        @include('partials.navbar')
        <main class="content">
            @if(session('success'))
                <div class="card" style="padding:12px 16px;margin-bottom:18px;border-right:3px solid var(--success);color:var(--success)">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="card" style="padding:12px 16px;margin-bottom:18px;border-right:3px solid var(--danger);color:var(--danger)">
                    <strong>يرجى مراجعة البيانات المدخلة.</strong>
                    <ul style="margin:6px 20px 0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </main>
        @include('partials.footer')
    </div>
</div>
<script>
function toggleSidebar(){
 const side=document.getElementById('appSidebar');
 const backdrop=document.getElementById('sidebarBackdrop');
 if(!side||!backdrop)return;
 side.classList.toggle('open');
 backdrop.classList.toggle('show');
}
document.addEventListener('keydown',e=>{if(e.key==='Escape'){document.getElementById('appSidebar')?.classList.remove('open');document.getElementById('sidebarBackdrop')?.classList.remove('show')}});
</script>
@stack('scripts')
</body>
</html>
