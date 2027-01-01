<div class="store-container">
    <div class="breadcrumbs"><a href="{{ route('store.home') }}">خانه</a><span>›</span><a href="{{ route('store.products') }}">فروشگاه</a><span>›</span>{{ $product->name }}</div>
    <div style="display:grid;grid-template-columns:1.05fr .95fr;gap:48px;align-items:start">
        <div>
            @php($gallery = $selectedVariant?->images?->isNotEmpty() ? $selectedVariant->images : $product->images)
            <div style="border-radius:22px;background:#f6f8fb;overflow:hidden;aspect-ratio:1/1;display:grid;place-items:center">
                @if($gallery->first())<img style="width:100%;height:100%;object-fit:cover" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($gallery->first()->path) }}" alt="{{ $gallery->first()->alt_text ?: $product->name }}">@else<span style="font-size:75px;color:#c7d2fe">◇</span>@endif
            </div>
            @if($gallery->count()>1)<div style="display:flex;gap:10px;margin-top:12px;overflow:auto">@foreach($gallery as $image)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->path) }}" alt="{{ $image->alt_text ?: $product->name }}" style="width:76px;height:76px;object-fit:cover;border-radius:12px;background:#f5f7fb">@endforeach</div>@endif
        </div>
        <div style="padding-top:10px">
            <div style="font-size:11px;color:#818cf8;font-weight:700">{{ $product->brand?->name ?? 'فروشگاه' }} @if($product->category) / {{ $product->category->name }} @endif</div>
            <h1 style="font-size:27px;line-height:1.7;margin:12px 0 8px">{{ $product->name }}</h1>
            @if($product->short_description)<p style="font-size:13px;line-height:2;color:#64748b;margin:0 0 18px">{{ $product->short_description }}</p>@endif
            <div style="height:1px;background:#edf0f4;margin:20px 0"></div>
            @if($product->activeVariants->count()>1)
                <label style="display:block;font-size:12px;font-weight:700;margin-bottom:9px">انتخاب مدل محصول</label>
                <select class="store-input" wire:model.live="selectedVariantId">
                    @foreach($product->activeVariants as $variant)<option value="{{ $variant->id }}">{{ $variant->name ?: 'مدل '.$variant->id }} — {{ App\Support\PersianFormat::number($variant->price) }} تومان</option>@endforeach
                </select>
            @elseif($selectedVariant)
                <div style="font-size:12px;color:#64748b;margin:14px 0">مدل محصول: <strong style="color:#334155">{{ $selectedVariant->name ?: 'مدل پیش‌فرض' }}</strong></div>
            @endif
            @if($selectedVariant)
                @if($selectedVariant->attributeValues->isNotEmpty())
                    <div style="display:flex;flex-wrap:wrap;gap:8px;margin:17px 0">
                        @foreach($selectedVariant->attributeValues as $value)
                            <span style="border:1px solid #e7eaf0;border-radius:9px;padding:7px 10px;font-size:11px;color:#475569">{{ $value->attribute?->name }}: {{ $value->value }}</span>
                        @endforeach
                    </div>
                @endif
                <div style="display:flex;align-items:baseline;gap:9px;margin:20px 0"><strong style="font-size:25px">{{ App\Support\PersianFormat::number($selectedVariant->price) }}</strong><span style="font-size:12px;color:#94a3b8">تومان</span>@if($selectedVariant->compare_at_price && $selectedVariant->compare_at_price>$selectedVariant->price)<del style="font-size:12px;color:#94a3b8">{{ App\Support\PersianFormat::number($selectedVariant->compare_at_price) }}</del>@endif</div>
                @php($available = (int)$selectedVariant->inventories->sum(fn($inventory)=>$inventory->quantity-$inventory->reserved_quantity-($inventory->quarantined_quantity ?? 0)))
                <div style="font-size:11px;color:{{ $available>0?'#059669':'#e11d48' }};margin-bottom:17px">{{ $available>0?'موجود در انبار':'ناموجود' }} @if($available>0) · {{ App\Support\PersianFormat::number($available) }} عدد قابل خرید @endif</div>
                <div style="display:flex;gap:10px;align-items:center">
                    <input class="store-input" style="width:95px;text-align:center" type="number" min="1" max="{{ max(1,$available) }}" wire:model="quantity">
                    <button class="store-button" type="button" wire:click="addToCart" @disabled($available<1)>افزودن به سبد خرید</button>
                </div>
                @error('cart')<div class="error-text">{{ $message }}</div>@enderror
                @if($notice)<div class="success-text">{{ $notice }} <a class="text-link" href="{{ route('store.cart') }}">مشاهده سبد خرید</a></div>@endif
            @else
                <div class="empty-state">در حال حاضر تنوع فعالی برای این محصول ثبت نشده است.</div>
            @endif
            @if($product->description)<div style="border-top:1px solid #edf0f4;margin-top:28px;padding-top:20px"><h3 style="font-size:14px">توضیحات محصول</h3><div style="font-size:12px;line-height:2.3;color:#64748b;white-space:pre-line">{{ $product->description }}</div></div>@endif
        </div>
    </div>
    <style>@media(max-width:760px){.store-container>div[style*="grid-template-columns:1.05fr"]{grid-template-columns:1fr!important;gap:22px!important}.store-container h1{font-size:22px!important}}</style>
</div>
