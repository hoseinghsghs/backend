<div>
    <style>
        .detail-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:20px}.detail-head h1{font-size:22px;margin:0 0 5px}.detail-head p{font-size:11px;color:#64748b;margin:0}.back-link{color:#4338ca;text-decoration:none;font-size:12px}.detail-grid{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(270px,1fr);gap:16px}.detail-card{background:#fff;border:1px solid #e8edf4;border-radius:16px;padding:19px;margin-bottom:15px}.detail-card h2{font-size:14px;margin:0 0 15px}.detail-table{width:100%;border-collapse:collapse}.detail-table td{padding:11px 5px;border-bottom:1px solid #f1f4f8;font-size:11px}.detail-table td:first-child{color:#64748b;width:36%}.detail-table td:last-child{font-weight:600}.order-items{width:100%;border-collapse:collapse}.order-items th,.order-items td{text-align:right;padding:11px 8px;border-bottom:1px solid #f1f4f8;font-size:11px}.order-items th{color:#94a3b8}.action-btn{border:0;border-radius:10px;background:#4f46e5;color:white;padding:11px 15px;font:inherit;font-size:11px;font-weight:700;cursor:pointer}.tracking-input{height:42px;width:100%;border:1px solid #dbe3ee;border-radius:10px;padding:0 11px;font:inherit;font-size:12px;margin:8px 0 12px}.flash-order{background:#ecfdf5;color:#047857;border-radius:10px;padding:11px 14px;font-size:11px;margin-bottom:13px}.error-text{font-size:10px;color:#be123c;margin-top:5px}.payment-row{padding:12px 0;border-bottom:1px solid #f1f4f8;font-size:11px;display:flex;justify-content:space-between;gap:12px}.subtle{font-size:10px;color:#94a3b8}@media(max-width:850px){.detail-grid{grid-template-columns:1fr}.detail-head{align-items:flex-start;flex-direction:column}}
    </style>
    <div class="detail-head"><div><h1>جزئیات سفارش {{ $order->order_number }}</h1><p>مشاهده اطلاعات مشتری، اقلام خریداری‌شده و سوابق پرداخت</p></div><a class="back-link" href="{{ route('admin.orders.index') }}">بازگشت به فهرست سفارش‌ها</a></div>
    @if(session()->has('order_success'))<div class="flash-order">{{ session('order_success') }}</div>@endif
    <div class="detail-grid">
        <div>
            <section class="detail-card">
                <h2>اقلام سفارش</h2>
                <div style="overflow:auto"><table class="order-items"><thead><tr><th>محصول</th><th>SKU</th><th>تعداد</th><th>قیمت واحد</th><th>جمع</th></tr></thead><tbody>
                @foreach($order->items as $item)
                    <tr><td><strong>{{ $item->product_name }}</strong><div class="subtle">{{ $item->variant_name ?: 'مدل اصلی' }}</div></td><td dir="ltr">{{ $item->sku }}</td><td>{{ App\Support\PersianFormat::number($item->quantity) }}</td><td>{{ App\Support\PersianFormat::number($item->unit_price) }}</td><td>{{ App\Support\PersianFormat::number($item->line_total) }}</td></tr>
                @endforeach
                </tbody></table></div>
                <table class="detail-table" style="margin-top:12px"><tr><td>جمع کالاها</td><td>{{ App\Support\PersianFormat::number($order->subtotal) }} تومان</td></tr><tr><td>تخفیف</td><td>{{ App\Support\PersianFormat::number($order->discount_total) }} تومان</td></tr><tr><td>هزینه ارسال</td><td>{{ App\Support\PersianFormat::number($order->shipping_fee) }} تومان</td></tr><tr><td>مبلغ نهایی</td><td>{{ App\Support\PersianFormat::number($order->total) }} تومان</td></tr></table>
            </section>
            <section class="detail-card">
                <h2>نشانی تحویل (تصویر زمان ثبت سفارش)</h2>
                <table class="detail-table">
                    <tr><td>تحویل‌گیرنده</td><td>{{ $order->recipient_name }}</td></tr>
                    <tr><td>موبایل</td><td dir="ltr">{{ $order->recipient_phone }}</td></tr>
                    <tr><td>استان و شهر</td><td>{{ $order->province }}، {{ $order->city }}</td></tr>
                    <tr><td>نشانی</td><td>{{ $order->address_line }}</td></tr>
                    <tr><td>کد پستی</td><td>{{ $order->postal_code ?: '—' }}</td></tr>
                    <tr><td>کد رهگیری</td><td dir="ltr">{{ $order->tracking_code ?: '—' }}</td></tr>
                    <tr><td>یادداشت مشتری</td><td>{{ $order->customer_note ?: '—' }}</td></tr>
                </table>
            </section>
        </div>
        <div>
            <section class="detail-card">
                <h2>وضعیت و عملیات سفارش</h2>
                <table class="detail-table">
                    <tr><td>وضعیت سفارش</td><td>{{ ['pending_payment'=>'در انتظار پرداخت','paid'=>'پرداخت‌شده','processing'=>'در حال پردازش','shipped'=>'ارسال‌شده','delivered'=>'تحویل‌شده','cancelled'=>'لغوشده','refunded'=>'مستردشده'][$order->status] ?? $order->status }}</td></tr>
                    <tr><td>وضعیت پرداخت</td><td>{{ ['unpaid'=>'پرداخت‌نشده','pending'=>'در حال بررسی','paid'=>'موفق','failed'=>'ناموفق','refunded'=>'مستردشده'][$order->payment_status] ?? $order->payment_status }}</td></tr>
                    <tr><td>ثبت سفارش</td><td>{{ $order->placed_at?->format('Y/m/d H:i') ?: '—' }}</td></tr>
                    <tr><td>پرداخت</td><td>{{ $order->paid_at?->format('Y/m/d H:i') ?: '—' }}</td></tr>
                </table>
                @if($order->status==='paid')
                    <button class="action-btn" type="button" wire:click="advance('processing')">شروع پردازش سفارش</button>
                @elseif($order->status==='processing')
                    <label class="subtle" for="trackingCode">کد رهگیری مرسوله (برای ارسال الزامی)</label>
                    <input id="trackingCode" class="tracking-input" wire:model="trackingCode" placeholder="کد رهگیری شرکت حمل‌ونقل">
                    @error('trackingCode')<div class="error-text">{{ $message }}</div>@enderror
                    <button class="action-btn" type="button" wire:click="advance('shipped')">ثبت ارسال و کسر موجودی</button>
                @elseif($order->status==='shipped')
                    <button class="action-btn" type="button" wire:click="advance('delivered')">ثبت تحویل به مشتری</button>
                @else
                    <p class="subtle">در وضعیت فعلی عملیات بعدی در دسترس نیست.</p>
                @endif
                @error('status')<div class="error-text">{{ $message }}</div>@enderror
            </section>
            <section class="detail-card">
                <h2>اطلاعات مشتری</h2>
                <table class="detail-table"><tr><td>نام</td><td>{{ $order->user?->name ?: $order->recipient_name }}</td></tr><tr><td>موبایل</td><td dir="ltr">{{ $order->user?->phone ?: $order->recipient_phone }}</td></tr><tr><td>ایمیل</td><td>{{ $order->user?->email ?: '—' }}</td></tr></table>
            </section>
            <section class="detail-card">
                <h2>سوابق پرداخت</h2>
                @forelse($order->paymentAttempts as $attempt)
                    <div class="payment-row"><div><strong>تلاش #{{ $attempt->id }}</strong><div class="subtle">{{ App\Support\PersianFormat::date($attempt->created_at) }}</div></div><div style="text-align:left"><strong>{{ ['requesting'=>'در حال ایجاد','redirect_ready'=>'ارسال به درگاه','callback_received'=>'دریافت پاسخ','verifying'=>'در حال تأیید','verified'=>'تأییدشده','settling'=>'در حال تسویه','settled'=>'تسویه‌شده','failed'=>'ناموفق'][$attempt->status] ?? $attempt->status }}</strong><div class="subtle">{{ App\Support\PersianFormat::number($attempt->amount_toman) }} تومان</div></div></div>
                @empty
                    <p class="subtle">هنوز تلاشی برای پرداخت ثبت نشده است.</p>
                @endforelse
            </section>
        </div>
    </div>
</div>
