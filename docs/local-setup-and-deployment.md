# راه‌اندازی و آماده‌سازی فروشگاه

این راهنما برای پروژه Laravel 13 و Livewire 4 است. اطلاعات محرمانه را فقط در فایل محیطی سرور قرار دهید و هرگز فایل .env واقعی را commit نکنید.

## پیش‌نیازها

- PHP 8.3 یا بالاتر با افزونه‌های PDO MySQL، Mbstring، OpenSSL، Fileinfo و SOAP
- Composer 2
- MySQL 8 یا نسخه سازگار
- Node.js و npm برای ساخت assetهای Vite
- وب‌سرور با document root روی پوشه public

## راه‌اندازی محلی

1. مخزن backend را دریافت کنید.
2. وابستگی‌ها را نصب کنید: `composer install`
3. فایل محیطی بسازید: `cp .env.example .env`
4. کلید برنامه را بسازید: `php artisan key:generate`
5. اتصال MySQL را در .env تنظیم کنید.
6. پایگاه داده را بسازید و migrationها را اجرا کنید: `php artisan migrate`
7. برای داده‌های نمونه در محیط local اجرا کنید: `php artisan db:seed`
8. لینک فایل‌های عمومی را بسازید: `php artisan storage:link`
9. وابستگی‌های فرانت وب را نصب و build کنید: `npm install && npm run build`
10. سرور توسعه را اجرا کنید: `php artisan serve`

Seeder فقط در محیط local/testing محصولات نمونه را ایجاد می‌کند. هر محصول نمونه یک تنوع، SKU و رکورد موجودی واقعی دارد. حساب مدیر تنها وقتی ایجاد می‌شود که ADMIN_EMAIL و ADMIN_PASSWORD در محیط تعریف شده باشند؛ هیچ رمز پیش‌فرضی در کد وجود ندارد.

## متغیرهای عملیاتی

| متغیر | کاربرد |
| --- | --- |
| FARAZSMS_API_KEY | کلید سرویس پیامک فراز |
| FARAZSMS_LINE_NUMBER | خط ارسال پیامک |
| FARAZSMS_OTP_PATTERN_CODE | کد الگوی OTP تأییدشده |
| FARAZSMS_OTP_VARIABLE | نام متغیر الگو؛ پیش‌فرض code |
| ADMIN_NAME / ADMIN_EMAIL / ADMIN_PASSWORD | ساخت حساب مدیر اولیه؛ فقط در صورت تنظیم هر دو ایمیل و رمز |
| MELLAT_TERMINAL_ID / MELLAT_USERNAME / MELLAT_PASSWORD | اعتبارنامه پذیرنده بانک ملت |
| CHECKOUT_RESERVATION_MINUTES | مدت رزرو موجودی سفارش پرداخت‌نشده؛ پیش‌فرض ۱۵ دقیقه |
| SHIPPING_FEE_TOMAN | هزینه ثابت ارسال به تومان؛ پیش‌فرض صفر تا زمان تعیین تعرفه |
| ORDER_RETURN_WINDOW_DAYS | مهلت درخواست مرجوعی پس از تحویل؛ پیش‌فرض ۷ روز |

## اجرای کارهای زمان‌بندی‌شده

در سرور باید Laravel Scheduler هر دقیقه اجرا شود. برای سرورهای Linux یک cron entry مانند زیر کافی است:

`* * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1`

Scheduler دو وظیفه را اجرا می‌کند:
- `payments:reconcile` برای تلاش مجدد امن در بررسی/تسویه پرداخت ملت.
- `orders:expire-reservations` برای لغو سفارش پرداخت‌نشده منقضی و آزادسازی رزرو.

## چک‌لیست پیش از انتشار

- APP_ENV=production و APP_DEBUG=false
- APP_KEY یکتا و محرمانه
- TLS/HTTPS اجباری و APP_URL صحیح
- MySQL backup و تست بازیابی
- دسترسی نوشتن فقط برای storage و bootstrap/cache
- اجرای `php artisan config:cache` و `php artisan route:cache` پس از تنظیم محیط
- اجرای `php artisan storage:link`
- ساخت assetها با `npm run build`
- ثبت cron برای scheduler و مانیتورینگ logها
- تنظیم اعتبارنامه واقعی فراز اس‌ام‌اس و بانک ملت در secret manager محیط production
- دریافت و آزمایش اطلاعات پذیرنده و callback URL بانک ملت در محیط رسمی آزمایشی
- تعیین تعرفه ارسال و مهلت مرجوعی مطابق سیاست واقعی فروشگاه
- اجرای migrationها در پنجره انتشار پس از backup؛ migrationهای کاتالوگ را روی دیتابیس واقعی بدون backup اجرا نکنید.

تست‌های CI از درگاه و پیامک fake استفاده می‌کنند و به معنی انجام تراکنش واقعی نیستند.
