<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f8fafc">
    <title>{{ config('app.name', 'فروشگاه') }} | پنل مدیریت</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @livewireStyles
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f5f7fb;color:#172033;font-family:'Vazirmatn',sans-serif}.shell{min-height:100vh;display:flex}.sidebar{width:258px;background:#111827;color:#e5e7eb;padding:26px 18px;display:flex;flex-direction:column;flex-shrink:0}.brand{display:flex;align-items:center;gap:12px;padding:0 8px 30px;font-weight:800;font-size:18px}.brand-icon{height:42px;width:42px;border-radius:14px;background:linear-gradient(135deg,#818cf8,#4f46e5);display:grid;place-items:center;color:#fff;font-size:20px}.nav-label{font-size:10px;color:#64748b;padding:16px 12px 8px}.nav-link{display:flex;align-items:center;gap:12px;color:#aeb8c9;text-decoration:none;padding:12px;border-radius:12px;font-size:13px;margin:3px 0}.nav-link.active{background:#312e81;color:white}.nav-link .ico{width:20px;text-align:center;font-size:16px}.side-bottom{margin-top:auto;border-top:1px solid #273244;padding-top:18px}.main{min-width:0;flex:1}.topbar{height:76px;background:#fff;border-bottom:1px solid #e9edf3;display:flex;align-items:center;justify-content:space-between;padding:0 34px}.top-title{font-weight:700;font-size:15px}.top-sub{font-size:11px;color:#94a3b8;margin-top:3px}.profile{display:flex;align-items:center;gap:10px;font-size:12px}.avatar{height:38px;width:38px;border-radius:13px;background:#eef2ff;color:#4338ca;display:grid;place-items:center;font-weight:800}.logout{border:1px solid #e2e8f0;background:white;border-radius:10px;padding:8px 12px;color:#64748b;font:inherit;font-size:11px;cursor:pointer}.content{max-width:1500px;margin:auto;padding:32px}.welcome{display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:26px}.welcome h1{font-size:24px;margin:0 0 6px}.welcome p{font-size:13px;color:#64748b;margin:0}.date-pill{background:#fff;border:1px solid #e8edf4;border-radius:12px;padding:10px 14px;color:#64748b;font-size:11px}.stats{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:16px}.stat{background:#fff;border:1px solid #e8edf4;border-radius:18px;padding:20px;box-shadow:0 3px 14px #0f172a05}.stat-top{display:flex;justify-content:space-between;align-items:center}.stat-icon{width:38px;height:38px;border-radius:12px;background:#eef2ff;color:#4f46e5;display:grid;place-items:center;font-size:17px}.stat-label{font-size:12px;color:#64748b;margin-top:18px}.stat-value{font-size:26px;font-weight:800;margin-top:5px;direction:ltr;text-align:right}.section{margin-top:26px;background:#fff;border:1px solid #e8edf4;border-radius:18px;overflow:hidden}.section-head{padding:20px 22px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #edf1f5}.section-head h2{font-size:15px;margin:0}.section-head span{font-size:11px;color:#94a3b8}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:560px}th,td{text-align:right;padding:15px 22px;border-bottom:1px solid #f1f4f8;font-size:12px}th{color:#94a3b8;font-weight:600;background:#fbfcfe}td{color:#475569}.product-name{font-weight:700;color:#1e293b}.status{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:5px 9px;background:#ecfdf5;color:#059669;font-size:10px}.status:before{content:'';width:5px;height:5px;border-radius:50%;background:currentColor}.empty{padding:35px;text-align:center;color:#94a3b8;font-size:12px}.footer-note{font-size:11px;color:#94a3b8;text-align:center;padding:22px}@media(max-width:1100px){.stats{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:760px){.sidebar{width:68px;padding:20px 8px}.brand{justify-content:center;padding:0 0 25px}.brand-name,.nav-link span:not(.ico),.nav-label,.side-bottom .nav-link span:not(.ico){display:none}.nav-link{justify-content:center;padding:13px 5px}.topbar{padding:0 16px}.content{padding:22px 14px}.stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.stat{padding:14px}.stat-value{font-size:21px}.welcome{align-items:flex-start;gap:12px;flex-direction:column}.date-pill{display:none}}
    </style>
</head>
<body>
    <div class="shell">
        <aside class="sidebar">
            <div class="brand"><div class="brand-icon">ن</div><span class="brand-name">مدیریت فروشگاه</span></div>
            <div class="nav-label">منوی اصلی</div>
            <a class="nav-link active" href="{{ route('admin.dashboard') }}"><span class="ico">⌂</span><span>داشبورد</span></a>
            <div class="nav-label">مدیریت فروشگاه</div>
            <a class="nav-link" href="{{ route('admin.products.index') }}"><span class="ico">▦</span><span>محصولات و تنوع‌ها</span></a>
            <div class="nav-link" aria-disabled="true"><span class="ico">▤</span><span>دسته‌بندی‌ها و برندها</span></div>
            <a class="nav-link" href="{{ route('admin.inventory.index') }}"><span class="ico">◫</span><span>موجودی و انبار</span></a>
            <a class="nav-link" href="{{ route('admin.orders.index') }}"><span class="ico">▣</span><span>سفارش‌ها</span></a>
            <div class="side-bottom"><div class="nav-link"><span class="ico">⚙</span><span>نسخه اول پنل مدیریت</span></div></div>
        </aside>
        <main class="main">
            <header class="topbar">
                <div><div class="top-title">پنل مدیریت فروشگاه</div><div class="top-sub">مدیریت یکپارچه فروشگاه آنلاین</div></div>
                <div class="profile"><div class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</div><span>{{ auth()->user()->name }}</span><button class="logout" type="button" wire:click="logout">خروج از حساب</button></div>
            </header>
            <div class="content">{{ $slot }}</div>
        </main>
    </div>
    @livewireScripts
</body>
</html>
