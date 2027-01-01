<div>
    <div class="welcome">
        <div><h1>سلام، {{ auth()->user()->name }} 👋</h1><p>به نمای کلی فروشگاه خوش آمدید. وضعیت بخش‌های اصلی را از اینجا دنبال کنید.</p></div>
        <div class="date-pill">نمای کلی فروشگاه</div>
    </div>
    <div class="stats">
        <article class="stat"><div class="stat-top"><span class="stat-icon">▦</span></div><div class="stat-label">تمام محصولات</div><div class="stat-value">{{ strtr(number_format($stats['products']), ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']) }}</div></article>
        <article class="stat"><div class="stat-top"><span class="stat-icon">✓</span></div><div class="stat-label">محصولات فعال</div><div class="stat-value">{{ strtr(number_format($stats['active_products']), ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']) }}</div></article>
        <article class="stat"><div class="stat-top"><span class="stat-icon">◇</span></div><div class="stat-label">تنوع‌های محصول</div><div class="stat-value">{{ strtr(number_format($stats['variants']), ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']) }}</div></article>
        <article class="stat"><div class="stat-top"><span class="stat-icon">▤</span></div><div class="stat-label">دسته‌بندی‌ها</div><div class="stat-value">{{ strtr(number_format($stats['categories']), ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']) }}</div></article>
        <article class="stat"><div class="stat-top"><span class="stat-icon">✳</span></div><div class="stat-label">برندها</div><div class="stat-value">{{ strtr(number_format($stats['brands']), ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']) }}</div></article>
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
                            <td>{{ strtr(number_format($product->variants_count), ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']) }}</td>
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
