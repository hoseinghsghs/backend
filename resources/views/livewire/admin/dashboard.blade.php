<div>
    <div class="welcome">
        <div><h1>سلام، {{ auth()->user()->name }} 👋</h1><p>به نمای کلی فروشگاه خوش آمدید. وضعیت بخش‌های اصلی را از اینجا دنبال کنید.</p></div>
        <div class="date-pill">نمای کلی فروشگاه</div>
    </div>
    <div class="stats">
        <article class="stat"><div class="stat-top"><span class="stat-icon">▦</span></div><div class="stat-label">تمام محصولات</div><div class="stat-value">{{ App\Support\PersianFormat::number($stats['products']) }}</div></article>
        <article class="stat"><div class="stat-top"><span class="stat-icon">✓</span></div><div class="stat-label">محصولات فعال</div><div class="stat-value">{{ App\Support\PersianFormat::number($stats['active_products']) }}</div></article>
        <article class="stat"><div class="stat-top"><span class="stat-icon">◇</span></div><div class="stat-label">تنوع‌های محصول</div><div class="stat-value">{{ App\Support\PersianFormat::number($stats['variants']) }}</div></article>
        <article class="stat"><div class="stat-top"><span class="stat-icon">▤</span></div><div class="stat-label">دسته‌بندی‌ها</div><div class="stat-value">{{ App\Support\PersianFormat::number($stats['categories']) }}</div></article>
        <article class="stat"><div class="stat-top"><span class="stat-icon">✳</span></div><div class="stat-label">برندها</div><div class="stat-value">{{ App\Support\PersianFormat::number($stats['brands']) }}</div></article>
    </div>
    <section class="section">
        <div class="section-head"><h2>آخرین محصولات ثبت‌شده</h2><span>۶ محصول اخیر</span></div>
        @if($recentProducts->isEmpty())
            <div class="empty">هنوز محصولی ثبت نشده است. پس از افزودن محصول، اطلاعات آن در این بخش نمایش داده می‌شود.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>نام محصول</th><th>دسته‌بندی</th><th>تعداد تنوع</th><th>وضعیت</th></tr></thead>
                    <tbody>
                    @foreach($recentProducts as $product)
                        <tr>
                            <td class="product-name">{{ $product->name }}</td>
                            <td>{{ $product->category?->name ?? 'بدون دسته‌بندی' }}</td>
                            <td>{{ App\Support\PersianFormat::number($product->variants_count) }}</td>
                            <td><span class="status" style="{{ $product->is_active ? '' : 'background:#fff7ed;color:#c2410c' }}">{{ $product->is_active ? 'فعال' : 'غیرفعال' }}</span></td>

                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    <div class="footer-note">نسخه پایه پنل مدیریت · ساختار آماده توسعه بخش‌های فروش، سفارش‌ها و گزارش‌ها</div>
</div>
