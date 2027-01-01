<div class="store-container" style="padding-top:28px;padding-bottom:35px">
    <div class="breadcrumbs"><a href="{{ route('store.home') }}">خانه</a><span>›</span>درخواست‌های مرجوعی</div>
    <div class="section-heading"><div><h1 style="font-size:23px;margin:0">درخواست‌های مرجوعی</h1><p>وضعیت بررسی و بازپرداخت کالاهای مرجوعی.</p></div><a class="text-link" href="{{ route('store.account.orders') }}">سفارش‌های من</a></div>
    @if(session('success'))<div class="success-text" style="margin-bottom:15px">{{ session('success') }}</div>@endif
    @if($returns->count())
        <div style="display:grid;gap:12px">
            @foreach($returns as $return)
                @php($status = ['requested'=>'در انتظار بررسی','approved'=>'درخواست تأیید شد','rejected'=>'درخواست رد شد','received'=>'کالا دریافت شد'][$return->status] ?? 'در حال بررسی')
                @php($refund = ['not_started'=>'هنوز آغاز نشده','pending'=>'در انتظار بازپرداخت','refunded'=>'بازپرداخت انجام شد'][$return->refund_status] ?? 'در حال بررسی')
                <article style="border:1px solid #edf0f4;border-radius:16px;padding:17px 19px">
                    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap"><strong style="font-size:13px">درخواست مرجوعی سفارش {{ $return->order?->order_number }}</strong><span style="font-size:11px;color:#64748b">{{ $status }}</span></div>
                    <p style="font-size:11px;color:#94a3b8;line-height:2;margin:9px 0">{{ $return->reason }}</p>
                    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;border-top:1px solid #f1f3f6;padding-top:12px"><span style="font-size:11px;color:#64748b">{{ $refund }}</span><strong style="font-size:12px">{{ App\Support\PersianFormat::number($return->refund_amount) }} تومان</strong></div>
                    @if($return->admin_note)<p style="font-size:11px;color:#64748b;margin:10px 0 0">یادداشت فروشگاه: {{ $return->admin_note }}</p>@endif
                </article>
            @endforeach
        </div>
        <div class="pagination-wrap">{{ $returns->links() }}</div>
    @else
        <div class="empty-state">درخواستی برای مرجوعی ثبت نکرده‌اید.</div>
    @endif
</div>
