<div>
    <style>
        .return-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;gap:12px}.return-head h1{font-size:23px;margin:0}.return-panel{background:#fff;border:1px solid #e8edf4;border-radius:16px;overflow:hidden}.return-table{width:100%;border-collapse:collapse;min-width:720px}.return-table th,.return-table td{text-align:right;padding:14px 16px;border-bottom:1px solid #f1f4f8;font-size:12px}.return-table th{color:#94a3b8;background:#fbfcfe}.return-link{color:#4f46e5;text-decoration:none;font-weight:700}.return-select{height:42px;border:1px solid #e2e8f0;border-radius:10px;padding:0 12px;font:inherit;background:#fff}.return-empty{text-align:center;padding:35px;color:#94a3b8}
    </style>
    <div class="return-head"><div><h1>درخواست‌های مرجوعی</h1><p style="font-size:12px;color:#64748b">بررسی کالاهای برگشتی و وضعیت بازپرداخت</p></div>
        <select class="return-select" wire:model.live="status"><option value="all">همه وضعیت‌ها</option><option value="requested">در انتظار بررسی</option><option value="approved">تأییدشده</option><option value="rejected">ردشده</option><option value="received">کالای دریافت‌شده</option></select>
    </div>
    <div class="return-panel"><div style="overflow:auto"><table class="return-table"><thead><tr><th>درخواست</th><th>شماره سفارش</th><th>مشتری</th><th>مبلغ قابل بازپرداخت</th><th>وضعیت</th><th>بازپرداخت</th><th></th></tr></thead><tbody>
    @forelse($returns as $item)
        <tr><td>#{{ $item->id }}</td><td>{{ $item->order?->order_number }}</td><td>{{ $item->user?->name }}<div style="color:#94a3b8" dir="ltr">{{ $item->user?->phone }}</div></td><td>{{ App\Support\PersianFormat::number($item->refund_amount) }} تومان</td><td>{{ ['requested'=>'در انتظار بررسی','approved'=>'تأییدشده','rejected'=>'ردشده','received'=>'دریافت‌شده'][$item->status] ?? $item->status }}</td><td>{{ ['not_started'=>'شروع نشده','pending'=>'در انتظار بازپرداخت','refunded'=>'بازپرداخت‌شده'][$item->refund_status] ?? $item->refund_status }}</td><td><a class="return-link" href="{{ route('admin.returns.show', $item->id) }}">مشاهده</a></td></tr>
    @empty<tr><td colspan="7" class="return-empty">درخواستی ثبت نشده است.</td></tr>@endforelse
    </tbody></table></div><div style="padding:14px">{{ $returns->links() }}</div></div>
</div>
