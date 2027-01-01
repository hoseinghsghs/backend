<div>
    <style>
        .return-detail-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px}.return-detail-head h1{font-size:22px;margin:0}.return-card{background:#fff;border:1px solid #e8edf4;border-radius:16px;padding:20px;margin-bottom:16px}.return-card h2{font-size:14px;margin:0 0 15px}.return-grid{display:grid;grid-template-columns:1fr 1fr;gap:15px}.return-table{width:100%;border-collapse:collapse}.return-table td{padding:10px;border-bottom:1px solid #f1f4f8;font-size:12px}.return-table td:first-child{color:#64748b}.return-note{width:100%;min-height:90px;border:1px solid #e2e8f0;border-radius:10px;padding:12px;font:inherit}.return-input{width:100%;height:43px;border:1px solid #e2e8f0;border-radius:10px;padding:0 12px;font:inherit}.return-actions{display:flex;gap:9px;flex-wrap:wrap;margin-top:12px}.return-btn{border:0;border-radius:10px;padding:11px 15px;font:inherit;font-size:12px;cursor:pointer;background:#4f46e5;color:white}.return-btn.secondary{background:#e2e8f0;color:#334155}.return-btn.danger{background:#be123c}.return-alert{padding:12px;border-radius:10px;background:#ecfdf5;color:#047857;font-size:12px;margin-bottom:15px}.return-error{color:#be123c;font-size:11px;margin-top:5px}@media(max-width:800px){.return-grid{grid-template-columns:1fr}}
    </style>
    <div class="return-detail-head"><h1>درخواست مرجوعی #{{ $return->id }}</h1><a href="{{ route('admin.returns.index') }}">بازگشت به فهرست</a></div>
    @if(session()->has('return_success'))<div class="return-alert">{{ session('return_success') }}</div>@endif
    <div class="return-grid">
        <section class="return-card"><h2>اطلاعات درخواست</h2>
            <table class="return-table"><tr><td>سفارش</td><td>{{ $return->order?->order_number }}</td></tr><tr><td>مشتری</td><td>{{ $return->user?->name }}</td></tr><tr><td>علت</td><td>{{ $return->reason }}</td></tr><tr><td>وضعیت</td><td>{{ $return->status }}</td></tr><tr><td>بازپرداخت</td><td>{{ $return->refund_status }}</td></tr><tr><td>مبلغ</td><td>{{ App\Support\PersianFormat::number($return->refund_amount) }} تومان</td></tr><tr><td>یادداشت مدیر</td><td>{{ $return->admin_note ?: '—' }}</td></tr></table>
        </section>
        <section class="return-card"><h2>اقلام مرجوعی</h2><table class="return-table"><thead><tr><td>محصول</td><td>تعداد</td><td>مبلغ</td></tr></thead><tbody>@foreach($return->items as $item)<tr><td>{{ $item->orderItem?->product_name }} / {{ $item->orderItem?->sku }}</td><td>{{ $item->quantity }}</td><td>{{ App\Support\PersianFormat::number($item->refund_amount) }} تومان</td></tr>@endforeach</tbody></table></section>
    </div>
    <section class="return-card"><h2>یادداشت مدیریت</h2><textarea class="return-note" wire:model="note" placeholder="توضیحات داخلی..."></textarea>@error('note')<div class="return-error">{{ $message }}</div>@enderror
        <div class="return-actions">
            @if($return->status==='requested')
                <button class="return-btn" wire:click="review(true)">تأیید درخواست</button><button class="return-btn danger" wire:click="review(false)">رد درخواست</button>
            @elseif($return->status==='approved')
                <button class="return-btn" wire:click="markReceived">ثبت دریافت کالا و انتقال به قرنطینه</button>
            @elseif($return->status==='received' && $return->refund_status==='pending')
                <input class="return-input" style="max-width:320px" wire:model="refundReference" placeholder="شماره رسید یا شناسه انتقال وجه">
                @error('refundReference')<div class="return-error">{{ $message }}</div>@enderror
                <button class="return-btn" wire:click="markRefunded">ثبت بازپرداخت انجام‌شده</button>
            @else
                <span style="font-size:12px;color:#64748b">در این وضعیت عملیات دیگری در دسترس نیست.</span>
            @endif
        </div>
        <p style="font-size:11px;color:#94a3b8;margin-top:14px">ثبت بازپرداخت در این صفحه فقط پس از انتقال واقعی وجه و با وارد کردن شماره رسید مجاز است؛ اتصال خودکار بازپرداخت بانکی هنوز پیاده‌سازی نشده است.</p>
    </section>
</div>
