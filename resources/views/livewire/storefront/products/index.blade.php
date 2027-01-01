<div class="store-container" style="padding-top:32px">
    <div class="breadcrumbs"><a href="{{ route('store.home') }}">خانه</a><span>›</span>فروشگاه</div>
    <div class="section-heading"><div><h2>فروشگاه محصولات</h2><p>محصول مورد نظرت را جست‌وجو و انتخاب کن.</p></div><span style="font-size:11px;color:#94a3b8">{{ App\Support\PersianFormat::number($products->total()) }} محصول</span></div>
    <div style="display:grid;grid-template-columns:230px minmax(0,1fr);gap:24px;align-items:start">
        <aside style="border:1px solid #edf0f4;border-radius:16px;padding:17px;position:sticky;top:105px">
            <label style="display:block;font-size:12px;font-weight:700;margin-bottom:10px">جست‌وجوی محصول</label>
            <input class="store-input" type="search" wire:model.live.debounce.350ms="search" placeholder="نام محصول...">
            <label style="display:block;font-size:12px;font-weight:700;margin:22px 0 10px">دسته‌بندی</label>
            <select class="store-input" wire:model.live="category"><option value="">همه دسته‌بندی‌ها</option>@foreach($categories as $item)<option value="{{ $item->slug }}">{{ $item->name }}</option>@endforeach</select>
            <label style="display:block;font-size:12px;font-weight:700;margin:22px 0 10px">مرتب‌سازی</label>
            <select class="store-input" wire:model.live="sort"><option value="latest">جدیدترین</option><option value="price_asc">ارزان‌ترین</option><option value="price_desc">گران‌ترین</option><option value="name_asc">نام محصول</option></select>
        </aside>
        <section>
            @if($products->isNotEmpty())
                <div class="product-grid">
                    @foreach($products as $product)
                        @php($image = $product->images->first())
                        <a class="product-card" wire:key="store-product-{{ $product->id }}" href="{{ route('store.product.show',$product->slug) }}">
                            <div class="product-image">@if($image)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->path) }}" alt="{{ $image->alt_text ?: $product->name }}" loading="lazy">@else<span class="product-placeholder">◇</span>@endif</div>
                            <div class="product-info"><div class="product-category">{{ $product->category?->name ?? 'محصول فروشگاه' }}</div><div class="product-name">{{ $product->name }}</div><div class="product-price">{{ App\Support\PersianFormat::number((int)$product->min_price) }} <small>تومان</small></div></div>
                        </a>
                    @endforeach
                </div>
                <div class="pagination-wrap">{{ $products->links() }}</div>
            @else
                <div class="empty-state">محصولی با این مشخصات پیدا نشد. فیلترها را تغییر بده.</div>
            @endif
        </section>
    </div>
    <style>@media(max-width:760px){.store-container>div[style*="grid-template-columns:230px"]{grid-template-columns:1fr!important}.store-container aside{position:static!important;display:grid;grid-template-columns:1fr 1fr;gap:10px}.store-container aside label{margin:0!important}.store-container aside input{grid-column:1/-1}}</style>
</div>
