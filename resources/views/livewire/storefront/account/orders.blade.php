<div class="store-container" style="padding-top:28px;padding-bottom:35px">
    <div class="breadcrumbs"><a href="{{ route('store.home') }}">خانه</a><span>›</span>سفارش‌های من</div>
    <div class="section-heading"><div><h1 style="font-size:23px;margin:0">سفارش‌های من</h1><p>وضعیت و جزئیات خریدهای خود را پیگیری کنید.</p></div><a class="text-link" href="{{ route('store.account.returns') }}">درخواست‌های مرجوعی</a></div>
    @if($orders->count())
        <div style="display:grid;gap:12px">
            @foreach($orders as $order)
                @php($status = ['pending_payment'=>'در انتظار پرداخت','paid'=>'پرداخت‌شده','processing'=>'در حال آماده‌سازی','shipped'=>'ارسال‌شده','delivered'=>'تحویل‌شده','cancelled'=>'لغوشده','refunded'=>'بازپرداخت‌شده'][$order->status] ?? 'در حال بررسی')
                <a href="{{ route('store.account.orders.show',$order->id) }}" style="border:1px solid #edf0f4;border-radius:16px;padding:17px 19px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap">
                    <div><strong style="font-size:13px">سفارش {{ $order->order_number }}</strong><div style="font-size:11px;color:#94a3b8;margin-top:7px">{{ App\Support\PersianFormat::date($order->placed_at) }} · {{ $order->items_count }} قلم</div></div>
                    <div style="display:flex;align-items:center;gap:15px"><span style="font-size:11px;color:#64748b">{{ $status }}</span><strong style="font-size:13px">{{ App\Support\PersianFormat::number($order->total) }} تومان</strong><span style="color:#94a3b8">←</span></div>
                </a>
            @endforeach
        </div>
        <div class="pagination-wrap">{{ $orders->links() }}</div>
    @else
        <div class="empty-state">هنوز سفارشی ثبت نکرده‌اید. <a class="text-link" href="{{ route('store.products') }}">مشاهده محصولات</a></div>
    @endif
</div>
