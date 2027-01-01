<div class="store-container" style="max-width:850px;padding-top:28px;padding-bottom:35px">
    <div class="breadcrumbs"><a href="{{ route('store.home') }}">خانه</a><span>›</span><a href="{{ route('store.account.orders') }}">سفارش‌ها</a><span>›</span>درخواست مرجوعی</div>
    <h1 style="font-size:22px;margin:0">درخواست مرجوعی سفارش {{ $order->order_number }}</h1>
    <p style="font-size:12px;color:#94a3b8;line-height:2">تعداد هر قلم را که می‌خواهید مرجوع کنید مشخص کنید. مبلغ نهایی پس از بررسی فروشگاه تأیید می‌شود.</p>
    <div style="border:1px solid #edf0f4;border-radius:17px;padding:20px;margin-top:18px">
        @foreach($order->items as $item)
            <div style="padding:13px 0;border-bottom:1px solid #f1f3f6"><div style="display:flex;justify-content:space-between;gap:12px;align-items:center"><div><strong style="font-size:12px">{{ $item->product_name }}</strong><div style="font-size:10px;color:#94a3b8;margin-top:5px">{{ $item->variant_name }} · خرید {{ $item->quantity }} عدد</div></div><div style="width:105px"><label style="display:block;font-size:10px;color:#64748b;margin-bottom:5px">تعداد مرجوعی</label><input class="store-input" type="number" min="0" max="{{ $item->quantity }}" wire:model="quantities.{{ $item->id }}"></div></div>
                <input class="store-input" style="margin-top:9px" wire:model="itemReasons.{{ $item->id }}" placeholder="دلیل این قلم (اختیاری)">
            </div>
        @endforeach
        @error('quantities')<div class="error-text">{{ $message }}</div>@enderror
        <label style="display:block;font-size:12px;font-weight:700;margin:18px 0 8px">دلیل کلی مرجوعی</label>
        <textarea class="store-input" style="height:100px;padding-top:12px" wire:model="reason" placeholder="لطفاً دلیل درخواست را توضیح دهید."></textarea>
        @error('reason')<div class="error-text">{{ $message }}</div>@enderror
        @error('order')<div class="error-text">{{ $message }}</div>@enderror
        @error('items')<div class="error-text">{{ $message }}</div>@enderror
        <div style="display:flex;gap:10px;margin-top:18px"><button class="store-button dark" wire:click="submit" wire:loading.attr="disabled">ثبت درخواست مرجوعی</button><a class="store-button light" href="{{ route('store.account.orders.show',$order->id) }}">انصراف</a></div>
    </div>
</div>
