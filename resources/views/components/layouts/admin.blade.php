<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#f8fafc">
    <title>{{ config('app.name', 'فروشگاه') }} | پنل مدیریت</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @livewireStyles
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f5f7fb;color:#172033;font-family:'Vazirmatn',sans-serif}.shell{min-height:100vh;display:flex}.sidebar{width:258px;background:#111827;color:#e5e7eb;padding:26px 18px;display:flex;flex-direction:column;flex-shrink:0}.brand{display:flex;align-items:center;gap:12px;padding:0 8px 30px;font-weight:800;font-size:18px}.brand-icon{height:42px;width:42px;border-radius:14px;background:linear-gradient(135deg,#818cf8,#4f46e5);display:grid;place-items:center;color:#fff;font-size:20px}.nav-label{font-size:10px;color:#64748b;padding:16px 12px 8px}.nav-link{display:flex;align-items:center;gap:12px;color:#aeb8c9;text-decoration:none;padding:12px;border-radius:12px;font-size:13px;margin:3px 0}.nav-link.active{background:#312e81;color:white}.nav-link .ico{width:20px;text-align:center;font-size:16px}.side-bottom{margin-top:auto;border-top:1px solid #273244;padding-top:18px}.main{min-width:0;flex:1}.topbar{height:76px;background:#fff;border-bottom:1px solid #e9edf3;display:flex;align-items:center;justify-content:space-between;padding:0 34px}.top-title{font-weight:700;font-size:15px}.top-sub{font-size:11px;color:#94a3b8;margin-top:3px}.profile{display:flex;align-items:center;gap:10px;font-size:12px}.avatar{height:38px;width:38px;border-radius:13px;background:#eef2ff;color:#4338ca;display:grid;place-items:center;font-weight:800}.logout{border:1px solid #e2e8f0;background:white;border-radius:10px;padding:8px 12px;color:#64748b;font:inherit;font-size:11px;cursor:pointer}.content{max-width:1500px;margin:auto;padding:32px}@media(max-width:760px){.sidebar{width:68px;padding:20px 8px}.brand{justify-content:center;padding:0 0 25px}.brand-name,.nav-link span:not(.ico),.nav-label{display:none}.nav-link{justify-content:center;padding:13px 5px}.topbar{padding:0 16px}.content{padding:22px 14px}}
    </style>
</head>
<body><div class="shell"><aside class="sidebar">
    <div class="brand"><div class="brand-icon">ن</div><span class="brand-name">مدیریت فروشگاه</span></div>
    <div class="nav-label">منوی اصلی</div><a class="nav-link" href="{{ route('admin.dashboard') }}"><span class="ico">⌂</span><span>داشبورد</span></a>
    <div class="nav-label">مدیریت فروشگاه</div><a class="nav-link" href="{{ route('admin.products.index') }}"><span class="ico">▦</span><span>محصولات و تنوع‌ها</span></a>
    <a class="nav-link" href="{{ route('admin.taxonomy.index') }}"><span class="ico">▤</span><span>دسته‌بندی‌ها و برندها</span></a>
    <a class="nav-link" href="{{ route('admin.attributes.index') }}"><span class="ico">◇</span><span>ویژگی‌ها و مقادیر</span></a>
    <a class="nav-link" href="{{ route('admin.inventory.index') }}"><span class="ico">◫</span><span>موجودی و انبار</span></a>
    <a class="nav-link" href="{{ route('admin.orders.index') }}"><span class="ico">▣</span><span>سفارش‌ها</span></a>
    <a class="nav-link" href="{{ route('admin.returns.index') }}"><span class="ico">↩</span><span>مرجوعی و بازپرداخت</span></a>
    <div class="side-bottom"><div class="nav-link"><span class="ico">⚙</span><span>نسخه اول پنل مدیریت</span></div></div>
</aside><main class="main"><header class="topbar"><div><div class="top-title">پنل مدیریت فروشگاه</div><div class="top-sub">مدیریت یکپارچه فروشگاه آنلاین</div></div><div class="profile"><div class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</div><span>{{ auth()->user()->name }}</span><form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="logout" type="submit">خروج از حساب</button></form></div></header><div class="content">{{ $slot }}</div></main></div>@livewireScripts</body>
</html>
