<div class="login-shell">
    <section class="intro">
        <div>
            <div class="brand"><span class="brand-mark">ن</span><span>مدیریت فروشگاه</span></div>
            <h1>همه‌چیز برای مدیریت بهتر، در یک نگاه.</h1>
            <p>از مدیریت محصولات و تنوع‌ها تا کنترل موجودی و عملکرد فروشگاه؛ یک فضای منظم برای اداره کسب‌وکار شما.</p>
        </div>
        <div class="intro-foot">سامانه مدیریت فروشگاه · دسترسی ویژه مدیران و کارکنان مجاز</div>
    </section>
    <section class="form-side">
        <div class="eyebrow">ورود امن مدیران</div>
        <h2>خوش آمدید</h2>
        <p class="muted">برای ورود به پنل، اطلاعات حساب مدیریتی خود را وارد کنید.</p>
        <form wire:submit="login">
            <label class="field" for="email">آدرس ایمیل</label>
            <input id="email" class="control" type="email" wire:model="email" autocomplete="username" placeholder="name@example.com" autofocus>
            @error('email') <div class="error">{{ $message }}</div> @enderror
            <label class="field" for="password">رمز عبور</label>
            <input id="password" class="control" type="password" wire:model="password" autocomplete="current-password" placeholder="رمز عبور حساب">
            @error('password') <div class="error">{{ $message }}</div> @enderror
            <label class="remember"><input type="checkbox" wire:model="remember"> مرا به خاطر بسپار</label>
            <button class="submit" type="submit" wire:loading.attr="disabled" wire:target="login"><span wire:loading.remove wire:target="login">ورود به پنل مدیریت</span><span wire:loading wire:target="login">در حال بررسی...</span></button>
        </form>
        <div class="secure">اتصال امن · فقط حساب‌های دارای دسترسی مدیریتی</div>
    </section>
</div>
