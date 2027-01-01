<div>
    <style>
        .inventory-head{display:flex;align-items:center;justify-content:space-between;gap:15px;margin-bottom:22px}.inventory-head h1{font-size:23px;margin:0 0 5px}.inventory-head p{font-size:12px;color:#64748b;margin:0}.inventory-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;margin-bottom:17px}.inventory-stat{background:#fff;border:1px solid #e8edf4;border-radius:15px;padding:17px}.inventory-stat span{font-size:11px;color:#64748b}.inventory-stat strong{display:block;font-size:23px;margin-top:7px}.inventory-toolbar{display:flex;gap:10px;margin-bottom:15px}.inventory-control{height:43px;border:1px solid #e2e8f0;border-radius:10px;padding:0 12px;font:inherit;font-size:12px;background:white}.inventory-toolbar input{flex:1;min-width:0}.inventory-table{background:white;border:1px solid #e8edf4;border-radius:16px;overflow:hidden}.inventory-table table{width:100%;border-collapse:collapse;min-width:650px}.inventory-table th,.inventory-table td{text-align:right;padding:14px 17px;border-bottom:1px solid #f1f4f8;font-size:11px}.inventory-table th{color:#94a3b8;background:#fbfcfe}.inventory-table td{color:#475569}.stock-good{color:#059669;font-weight:800}.stock-low{color:#dc2626;font-weight:800}.adjust-panel{background:#fff;border:1px solid #c7d2fe;border-radius:15px;padding:18px;margin:15px 0}.adjust-grid{display:grid;grid-template-columns:1fr 1fr 1.5fr auto;gap:10px;align-items:end}.adjust-grid label{display:block;font-size:10px;color:#64748b;margin-bottom:5px}.adjust-grid input,.adjust-grid select{width:100%;height:40px;border:1px solid #dbe3ee;border-radius:9px;padding:0 9px;font:inherit;font-size:11px}.flash-ok{background:#ecfdf5;color:#047857;border-radius:10px;padding:11px 14px;font-size:11px;margin-bottom:14px}.pagination{padding:14px}.empty-stock{text-align:center;padding:35px;color:#94a3b8;font-size:12px}@media(max-width:700px){.inventory-stats{grid-template-columns:1fr 1fr}.adjust-grid{grid-template-columns:1fr 1fr}.inventory-head{align-items:flex-start;flex-direction:column}.inventory-toolbar{flex-direction:column}.inventory-toolbar .inventory-control{width:100%}}
    </style>

    <div class="inventory-head">
        <div><h1>مدیریت موجودی انبار</h1><p>کنترل موجودی هر تنوع و ثبت تمام اصلاحات در گردش انبار</p></div>
    </div>

    @if(session()->has('inventory_success'))<div class="flash-ok">{{ session('inventory_success') }}</div>@endif

    <div class="inventory-stats">
        <div class="inventory-stat"><span>مجموع واحدهای موجود</span><strong>{{ App\Support\PersianFormat::number($totalUnits) }}</strong></div>
        <div class="inventory-stat"><span>واحدهای رزروشده</span><strong>{{ App\Support\PersianFormat::number($reservedUnits) }}</strong></div>
        <div class="inventory-stat"><span>واحدهای قرنطینه</span><strong>{{ App\Support\PersianFormat::number($quarantinedUnits) }}</strong></div>
        <div class="inventory-stat"><span>موجودی قابل فروش</span><strong>{{ App\Support\PersianFormat::number($availableUnits) }}</strong></div>
    </div>

    <div class="inventory-toolbar">
        <input class="inventory-control" type="search" wire:model.live.debounce.350ms="search" placeholder="جست‌وجوی نام محصول یا SKU...">
        <select class="inventory-control" wire:model.live="warehouseId">
            <option value="">همه انبارها</option>
            @foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach
        </select>
    </div>

    @if($selectedInventoryId)
        <section class="adjust-panel">
            <h2 style="font-size:13px;margin:0 0 13px">{{ $direction === 'release_quarantine' ? 'آزادسازی کالای تأییدشده از قرنطینه' : 'اصلاح موجودی' }}</h2>
            <div class="adjust-grid">
                <div><label>نوع عملیات</label><select wire:model="direction"><option value="increase">افزایش موجودی</option><option value="decrease">کاهش موجودی</option><option value="release_quarantine">آزادسازی از قرنطینه</option></select></div>
                <div><label>تعداد واحد</label><input type="number" min="1" wire:model="quantity" placeholder="مثلاً 5">@error('quantity')<div class="form-error">{{ $message }}</div>@enderror</div>
                <div><label>توضیح عملیات</label><input wire:model="note" placeholder="علت اصلاح موجودی"></div>
                <div style="display:flex;gap:7px"><button class="primary-btn" type="button" wire:click="adjust" wire:loading.attr="disabled">ثبت اصلاح</button><button class="secondary-btn" type="button" wire:click="closeAdjustment">انصراف</button></div>
            </div>
        </section>
    @endif

    <section class="inventory-table">
        @if($inventories->isEmpty())
            <div class="empty-stock">موردی برای نمایش وجود ندارد.</div>
        @else
            <div style="overflow:auto">
                <table>
                    <thead><tr><th>محصول و تنوع</th><th>SKU</th><th>انبار</th><th>موجودی کل</th><th>رزرو</th><th>قرنطینه</th><th>قابل فروش</th><th>عملیات</th></tr></thead>
                    <tbody>
                        @foreach($inventories as $inventory)
                            <tr wire:key="inventory-{{ $inventory->id }}">
                                <td><strong>{{ $inventory->productVariant?->product?->name }}</strong><div class="subtle">{{ $inventory->productVariant?->name ?: 'مدل اصلی' }}</div></td>
                                <td dir="ltr">{{ $inventory->productVariant?->sku }}</td>
                                <td>{{ $inventory->warehouse?->name }}</td>
                                <td>{{ App\Support\PersianFormat::number($inventory->quantity) }}</td>
                                <td>{{ App\Support\PersianFormat::number($inventory->reserved_quantity) }}</td>
                                <td>{{ App\Support\PersianFormat::number($inventory->quarantined_quantity) }}</td>
                                <td class="{{ $inventory->available_quantity > 0 ? 'stock-good' : 'stock-low' }}">{{ App\Support\PersianFormat::number($inventory->available_quantity) }}</td>
                                <td style="white-space:nowrap"><button class="secondary-btn" type="button" wire:click="openAdjustment({{ $inventory->id }})">اصلاح موجودی</button>
                                    @if($inventory->quarantined_quantity > 0)<button class="secondary-btn" type="button" wire:click="openQuarantineRelease({{ $inventory->id }})" style="margin-right:5px">آزادسازی قرنطینه</button>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $inventories->links() }}</div>
        @endif
    </section>

    <section class="inventory-table" style="margin-top:18px">
        <div style="padding:17px 18px;border-bottom:1px solid #f1f4f8">
            <h2 style="font-size:13px;margin:0">آخرین گردش‌های انبار</h2>
            <p class="subtle">سوابق ثبت‌شده برای پیگیری تغییرات موجودی</p>
        </div>
        @if($movements->isEmpty())
            <div class="empty-stock">هنوز گردش انباری ثبت نشده است.</div>
        @else
            <div style="overflow:auto">
                <table>
                    <thead><tr><th>زمان</th><th>محصول</th><th>انبار</th><th>نوع عملیات</th><th>تعداد</th><th>ثبت‌کننده</th><th>توضیحات</th></tr></thead>
                    <tbody>
                        @foreach($movements as $movement)
                            <tr wire:key="movement-{{ $movement->id }}">
                                <td>{{ App\Support\PersianFormat::date($movement->created_at) }}</td>
                                <td>{{ $movement->productVariant?->product?->name }}<div class="subtle">{{ $movement->productVariant?->sku }}</div></td>
                                <td>{{ $movement->warehouse?->name }}</td>
                                <td>{{ ['initial' => 'موجودی اولیه', 'adjustment_in' => 'افزایش موجودی', 'adjustment_out' => 'کاهش موجودی', 'return_in' => 'ورود مرجوعی', 'quarantine_release' => 'آزادسازی قرنطینه', 'reservation' => 'رزرو', 'reservation_release' => 'آزادسازی رزرو', 'sale' => 'خروج فروش'][$movement->type] ?? $movement->type }}</td>
                                <td>{{ App\Support\PersianFormat::number($movement->quantity) }}</td>
                                <td>{{ $movement->creator?->name ?? 'سیستم' }}</td>
                                <td>{{ $movement->note ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
