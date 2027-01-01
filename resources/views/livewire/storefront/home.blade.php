<div>
    <section class="store-container" style="padding-top:34px">
        <div style="background:linear-gradient(115deg,#101b36 0%,#283b75 55%,#5b55b8 100%);border-radius:26px;min-height:330px;padding:45px 52px;color:white;display:flex;align-items:center;justify-content:space-between;gap:25px;overflow:hidden;position:relative">
            <div style="position:relative;z-index:1;max-width:570px"><div style="font-size:11px;color:#c7d2fe;margin-bottom:13px">تجربه‌ای متفاوت از خرید آنلاین</div><h1 style="font-size:clamp(28px,4vw,43px);line-height:1.55;margin:0;font-weight:800">انتخابی هوشمندانه،<br>خریدی لذت‌بخش</h1><p style="font-size:13px;color:#dbeafe;line-height:2;margin:13px 0 23px">محصولات مورد علاقه‌ات را پیدا کن و با اطمینان خرید کن.</p><a class="store-button" style="background:#fff;color:#27336c" href="{{ route('store.products') }}">مشاهده محصولات <span>←</span></a></div>
            <div style="width:270px;height:270px;flex-shrink:0;border-radius:50%;border:1px solid #ffffff30;background:radial-gradient(circle at 35% 35%,#ffffff35,#ffffff08 65%);display:grid;place-items:center;font-size:100px;color:#ffffffb8">✦</div>
        </div>
    </section>
    <section class="store-container store-section">
        <div class="section-heading"><div><h2>دسته‌بندی‌های محبوب</h2><p>از دسته‌بندی مورد نظرت شروع کن</p></div><a class="text-link" href="{{ route('store.products') }}">همه محصولات ←</a></div>
        @if($categories->isNotEmpty())
            <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px">
                @foreach($categories as $category)
                    <a href="{{ route('store.products',['category'=>$category->slug]) }}" style="border:1px solid #edf0f4;border-radius:15px;padding:19px;background:#fbfcff;display:flex;align-items:center;justify-content:space-between;gap:10px">
                        <div><div style="font-size:13px;font-weight:700">{{ $category->name }}</div><div style="font-size:10px;color:#94a3b8;margin-top:5px">{{ $category->children->count() }} زیرگروه</div></div><span style="font-size:22px;color:#818cf8">◈</span>
                    </a>
                @endforeach
            </div>
        @else
            <div class="empty-state">دسته‌بندی‌ها به‌زودی اضافه می‌شوند.</div>
        @endif
    </section>
    <section class="store-container store-section" style="padding-top:5px">
        <div class="section-heading"><div><h2>تازه‌های فروشگاه</h2><p>جدیدترین محصولاتی که به فروشگاه اضافه شده‌اند</p></div><a class="text-link" href="{{ route('store.products') }}">مشاهده همه ←</a></div>
        @if($products->isNotEmpty())
            <div class="product-grid">
                @foreach($products as $product)
                    @php($image = $product->images->first())
                    <a class="product-card" href="{{ route('store.product.show',$product->slug) }}">
                        <div class="product-image">@if($image)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->path) }}" alt="{{ $image->alt_text ?: $product->name }}" loading="lazy">@else<span class="product-placeholder">◇</span>@endif</div>
                        <div class="product-info"><div class="product-category">{{ $product->category?->name ?? 'محصول فروشگاه' }}</div><div class="product-name">{{ $product->name }}</div><div class="product-price">{{ App\Support\PersianFormat::number((int)$product->min_price) }} <small>تومان</small></div></div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="empty-state">هنوز محصولی برای نمایش ثبت نشده است.</div>
        @endif
    </section>
</div>
