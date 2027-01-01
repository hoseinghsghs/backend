<div class="store-container" style="padding-top:28px;padding-bottom:35px;max-width:900px">
    <div class="breadcrumbs"><a href="{{ route('store.home') }}">خانه</a><span>›</span><a href="{{ route('store.account.orders') }}">سفارش‌های من</a><span>›</span>جزئیات سفارش</div>
    @php($status = ['pending_payment'=>'در انتظار پرداخت','paid'=>'پرداخت‌شده','processing'=>'در حال آماده‌سازی','shipped'=>'ارسال‌شده','delivered'=>'تحویل‌شده','cancelled'=>'لغوشده','refunded'=>'بازپرداخت‌شده'][$order->status] ?? 'در حال بررسی')
    <div class="section-heading"><div><h1 style="font-size:22px;margin:0">سفارش {{ $order->order_number }}</h1><p>{{ $status }} · {{ App\Support\PersianFormat::date($order->placed_at) }}</p></div>@if($order->status===\App\Models\Order::STATUS_DELIVERED)<a class="store-button light" href="{{ route('store.account.returns.create',$order->id) }}">درخواست مرجوعی</a>@endif</div>
    <section style="border:1px solid #edf0f4;border-radius:17px;padding:20px;margin-bottom:16px"><h2 style="font-size:14px;margin:0 0 14px">اقلام سفارش</h2>
        @foreach($order->items as $item)
            <div style="display:flex;justify-content:space-between;gap:14px;padding:13px 0;border-bottom:1px solid #f1f3f6"><div><strong style="font-size:12px">{{ $item->product_name }}</strong><div style="font-size:10px;color:#94a3b8;margin-top:5px">{{ $item->variant_name }} · کد {{ $item->sku }} · تعداد {{ $item->quantity }}</div></div><strong style="font-size:12px">{{ App\Support\PersianFormat::number($item->line_total) }} تومان</strong></div>
        @endforeach
        <div style="display:flex;justify-content:space-between;margin-top:18px;font-size:14px"><strong>مبلغ کل</strong><strong>{{ App\Support\PersianFormat::number($order->total) }} تومان</strong></div>
    </section>
    <section style="border:1px solid #edf0f4;border-radius:17px;padding:20px"><h2 style="font-size:14px;margin:0 0 12px">نشانی تحویل</h2><p style="font-size:12px;color:#64748b;line-height:2;margin:0">{{ $order->recipient_name }} · {{ $order->recipient_phone }}<br>{{ $order->province }}، {{ $order->city }}، {{ $order->address_line }}<br>کد پستی: {{ $order->postal_code ?: 'ثبت نشده' }}</p>
        @if($order->tracking_code)<p style="font-size:12px;margin:12px 0 0">کد رهگیری: <strong>{{ $order->tracking_code }}</strong></p>@endif
    </section>
    <div style="margin-top:17px"><a class="text-link" href="{{ route('store.account.orders') }}">بازگشت به سفارش‌ها</a></div>
</div>
