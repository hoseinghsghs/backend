<div>
    <style>
        .orders-head{display:flex;justify-content:space-between;align-items:center;gap:15px;margin-bottom:22px}.orders-head h1{font-size:23px;margin:0 0 5px}.orders-head p{font-size:12px;color:#64748b;margin:0}.order-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:17px}.order-stat{background:#fff;border:1px solid #e8edf4;border-radius:15px;padding:15px}.order-stat span{font-size:11px;color:#64748b}.order-stat strong{display:block;font-size:23px;margin-top:6px}.order-tools{display:flex;gap:10px;margin-bottom:15px}.order-control{height:43px;border:1px solid #e2e8f0;border-radius:10px;padding:0 12px;font:inherit;font-size:12px;background:#fff}.order-tools input{flex:1;min-width:0}.order-panel{background:#fff;border:1px solid #e8edf4;border-radius:16px;overflow:hidden}.order-table{width:100%;border-collapse:collapse;min-width:850px}.order-table th,.order-table td{text-align:right;padding:14px 16px;border-bottom:1px solid #f1f4f8;font-size:11px}.order-table th{color:#94a3b8;background:#fbfcfe}.order-no{font-weight:800;color:#1e293b;direction:ltr;display:inline-block}.muted{color:#94a3b8;font-size:10px;margin-top:4px}.status-chip{display:inline-flex;padding:5px 9px;border-radius:30px;background:#eef2ff;color:#4338ca;font-size:10px;white-space:nowrap}.status-chip.green{background:#ecfdf5;color:#047857}.status-chip.orange{background:#fff7ed;color:#c2410c}.status-chip.red{background:#fff1f2;color:#be123c}.order-link{display:inline-flex;text-decoration:none;background:#eef2ff;color:#4338ca;border-radius:9px;padding:8px 11px;font-size:11px;font-weight:700}.empty-orders{text-align:center;padding:40px;color:#94a3b8;font-size:12px}.pagination{padding:14px}@media(max-width:700px){.orders-head{align-items:flex-start;flex-direction:column}.order-stats{grid-template-columns:1fr 1fr}.order-tools{flex-direction:column}.order-tools .order-control{width:100%}}
    </style>
    <div class="orders-head"><div><h1>مدیریت سفارش‌ها</h1><p>پیگیری وضعیت سفارش، پرداخت مشتری و مراحل ارسال</p></div></div>
    <div class="order-stats">
        <div class="order-stat"><span>کل سفارش‌ها</span><strong>{{ App\Support\PersianFormat::number($counts['all']) }}</strong></div>
        <div class="order-stat"><span>در انتظار پرداخت</span><strong>{{ App\Support\PersianFormat::number($counts['pending']) }}</strong></div>
        <div class="order-stat"><span>پرداخت‌شده</span><strong>{{ App\Support\PersianFormat::number($counts['paid']) }}</strong></div>
        <div class="order-stat"><span>در حال پردازش / ارسال</span><strong>{{ App\Support\PersianFormat::number($counts['shipping']) }}</strong></div>
    </div>
    <div class="order-tools">
        <input class="order-control" type="search" wire:model.live.debounce.350ms="search" placeholder="شماره سفارش، نام یا موبایل مشتری...">
        <select class="order-control" wire:model.live="status">
            <option value="all">همه وضعیت سفارش</option>
            <option value="pending_payment">در انتظار پرداخت</option>
            <option value="paid">پرداخت‌شده</option>
            <option value="processing">در حال پردازش</option>
            <option value="shipped">ارسال‌شده</option>
            <option value="delivered">تحویل‌شده</option>
            <option value="cancelled">لغوشده</option>
        </select>
        <select class="order-control" wire:model.live="paymentStatus">
            <option value="all">همه وضعیت پرداخت</option>
            <option value="unpaid">پرداخت‌نشده</option>
            <option value="pending">در حال بررسی</option>
            <option value="paid">موفق</option>
            <option value="failed">ناموفق</option>
            <option value="refunded">مستردشده</option>
        </select>
    </div>
    <section class="order-panel">
        @if($orders->isEmpty())
            <div class="empty-orders">سفارشی با این مشخصات پیدا نشد.</div>
        @else
            <div style="overflow:auto">
                <table class="order-table">
                    <thead><tr><th>شماره سفارش</th><th>مشتری</th><th>تاریخ ثبت</th><th>تعداد اقلام</th><th>مبلغ کل</th><th>وضعیت سفارش</th><th>پرداخت</th><th>جزئیات</th></tr></thead>
                    <tbody>
                    @foreach($orders as $order)
                        <tr wire:key="order-{{ $order->id }}">
                            <td><span class="order-no">{{ $order->order_number }}</span></td>
                            <td><strong>{{ $order->recipient_name }}</strong><div class="muted" dir="ltr">{{ $order->recipient_phone }}</div></td>
                            <td>{{ App\Support\PersianFormat::date($order->created_at) }}</td>
                            <td>{{ App\Support\PersianFormat::number($order->items_count) }}</td>
                            <td>{{ App\Support\PersianFormat::number($order->total) }} تومان</td>
                            <td><span class="status-chip {{ in_array($order->status,['paid','delivered'],true)?'green':(in_array($order->status,['cancelled'],true)?'red':'orange') }}">{{ ['pending_payment'=>'در انتظار پرداخت','paid'=>'پرداخت‌شده','processing'=>'در حال پردازش','shipped'=>'ارسال‌شده','delivered'=>'تحویل‌شده','cancelled'=>'لغوشده','refunded'=>'مستردشده'][$order->status] ?? $order->status }}</span></td>
                            <td><span class="status-chip {{ $order->payment_status==='paid'?'green':($order->payment_status==='failed'?'red':'orange') }}">{{ ['unpaid'=>'پرداخت‌نشده','pending'=>'در حال بررسی','paid'=>'موفق','failed'=>'ناموفق','refunded'=>'مستردشده'][$order->payment_status] ?? $order->payment_status }}</span></td>
                            <td><a class="order-link" href="{{ route('admin.orders.show',$order) }}">مشاهده سفارش</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $orders->links() }}</div>
        @endif
    </section>
</div>
