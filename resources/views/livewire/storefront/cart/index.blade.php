<div class="store-container" style="padding-top:32px">
    <div class="breadcrumbs"><a href="{{ route('store.home') }}">خانه</a><span>›</span>سبد خرید</div>
    <div class="section-heading"><div><h2>سبد خرید شما</h2><p>قبل از ادامه، محصولات و تعداد آن‌ها را بررسی کن.</p></div></div>
    @if(count($items))
        <div style="display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:22px;align-items:start">
            <section style="border:1px solid #edf0f4;border-radius:17px;overflow:hidden">
                @foreach($items as $item)
                    <div wire:key="cart-{{ $item['variant']->id }}" style="display:flex;align-items:center;gap:16px;padding:16px;border-bottom:1px solid #f1f3f6">
                        @if($item['image_url'])<img src="{{ $item['image_url'] }}" alt="{{ $item['variant']->product->name }}" style="width:86px;height:86px;object-fit:cover;border-radius:12px;background:#f5f7fb">@else<div style="width:86px;height:86px;border-radius:12px;background:#f5f7fb;display:grid;place-items:center;color:#a5b4fc;font-size:28px">◇</div>@endif
                        <div style="flex:1;min-width:0"><a href="{{ route('store.product.show',$item['variant']->product->slug) }}" style="font-size:13px;font-weight:700">{{ $item['variant']->product->name }}</a><div style="font-size:11px;color:#94a3b8;margin-top:5px">{{ $item['variant']->name ?: 'مدل پیش‌فرض' }}</div><div style="font-size:12px;font-weight:700;margin-top:8px">{{ App\Support\PersianFormat::number($item['variant']->price) }} تومان</div></div>
                        <div style="display:flex;align-items:center;gap:7px"><button class="header-action" wire:click="updateQuantity({{ $item['variant']->id }},{{ $item['quantity']-1 }})">−</button><strong style="font-size:12px">{{ App\Support\PersianFormat::number($item['quantity']) }}</strong><button class="header-action" wire:click="updateQuantity({{ $item['variant']->id }},{{ $item['quantity']+1 }})">＋</button></div>
                        <div style="font-size:12px;font-weight:800;min-width:100px;text-align:left">{{ App\Support\PersianFormat::number($item['line_total']) }} تومان</div>
                        <button class="header-action" style="color:#e11d48" wire:click="remove({{ $item['variant']->id }})" aria-label="حذف محصول">×</button>
                    </div>
                @endforeach
            </section>
            <aside style="border:1px solid #edf0f4;border-radius:17px;padding:20px;position:sticky;top:105px">
                <h3 style="font-size:14px;margin:0 0 18px">خلاصه سفارش</h3><div style="display:flex;justify-content:space-between;font-size:12px;color:#64748b"><span>جمع محصولات</span><strong>{{ App\Support\PersianFormat::number($total) }} تومان</strong></div><div style="height:1px;background:#edf0f4;margin:17px 0"></div><div style="display:flex;justify-content:space-between;font-size:13px;font-weight:800"><span>مبلغ کل</span><strong>{{ App\Support\PersianFormat::number($total) }} تومان</strong></div>
                <div style="margin-top:17px;font-size:10px;line-height:2;color:#94a3b8">هزینه ارسال و تخفیف در مرحله تسویه‌حساب محاسبه می‌شوند.</div>
                <div style="margin-top:18px"><a class="store-button dark" style="width:100%" href="{{ route('store.checkout') }}">ادامه به تسویه‌حساب</a></div>
                <div style="margin-top:12px;font-size:10px;color:#94a3b8;text-align:center">برای ثبت سفارش، ورود با شماره موبایل الزامی است.</div>
            </aside>
        </div>
    @else
        <div class="empty-state"><div style="font-size:35px;margin-bottom:10px">♧</div>سبد خریدت هنوز خالی است.<div style="margin-top:18px"><a class="store-button" href="{{ route('store.products') }}">رفتن به فروشگاه</a></div></div>
    @endif
    <style>@media(max-width:800px){.store-container>div[style*="grid-template-columns:minmax(0,1fr) 320px"]{grid-template-columns:1fr!important}.store-container aside{position:static!important}.store-container section>div{flex-wrap:wrap}.store-container section>div>div:nth-child(2){min-width:140px}}</style>
</div>
