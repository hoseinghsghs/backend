<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111827">
    <title>{{ config('app.name', 'فروشگاه') }} | ورود مدیریت</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @livewireStyles
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;font-family:'Vazirmatn',sans-serif;background:radial-gradient(circle at 15% 10%,#dbeafe 0,transparent 30%),linear-gradient(135deg,#f8fafc,#eef2ff);color:#172033;display:grid;place-items:center;padding:24px}.login-shell{width:min(100%,980px);display:grid;grid-template-columns:1fr 1fr;background:#fff;border:1px solid #e5eaf2;border-radius:28px;overflow:hidden;box-shadow:0 28px 80px #1e293b18}.intro{padding:54px;background:linear-gradient(145deg,#172554,#312e81);color:white;display:flex;flex-direction:column;justify-content:space-between;min-height:570px}.brand{display:flex;align-items:center;gap:12px;font-weight:800;font-size:20px}.brand-mark{width:44px;height:44px;border-radius:15px;background:#ffffff20;display:grid;place-items:center;font-size:22px}.intro h1{font-size:34px;line-height:1.6;margin:48px 0 12px}.intro p{color:#c7d2fe;line-height:2}.intro-foot{font-size:12px;color:#a5b4fc}.form-side{padding:58px 52px;display:flex;flex-direction:column;justify-content:center}.eyebrow{font-size:12px;font-weight:700;color:#6366f1;margin-bottom:10px}.form-side h2{font-size:26px;margin:0 0 8px}.muted{color:#64748b;font-size:14px;margin:0 0 32px}.field{display:block;font-size:13px;font-weight:600;margin:18px 0 8px}.control{width:100%;height:50px;border:1px solid #dbe2ea;border-radius:13px;padding:0 15px;font:inherit;outline:none;transition:.2s;background:#fff}.control:focus{border-color:#6366f1;box-shadow:0 0 0 4px #6366f11a}.error{color:#dc2626;font-size:12px;margin-top:7px}.remember{display:flex;align-items:center;gap:9px;color:#475569;font-size:13px;margin:18px 0 24px}.submit{width:100%;height:52px;border:0;border-radius:14px;background:#4f46e5;color:#fff;font:inherit;font-weight:700;cursor:pointer;box-shadow:0 8px 20px #4f46e533}.submit:hover{background:#4338ca}.submit:disabled{opacity:.65;cursor:wait}.secure{margin-top:22px;text-align:center;color:#94a3b8;font-size:11px}@media(max-width:760px){.login-shell{grid-template-columns:1fr}.intro{min-height:auto;padding:28px}.intro h1{font-size:24px;margin:22px 0 4px}.intro-foot{display:none}.form-side{padding:34px 26px}}
    </style>
</head>
<body>
    {{ $slot }}
    @livewireScripts
</body>
</html>
