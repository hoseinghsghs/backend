<div class="store-container" style="max-width:1000px;padding-top:28px;padding-bottom:35px">
    <div class="breadcrumbs"><a href="{{ route('store.home') }}">خانه</a><span>›</span>نشانی‌های من</div>
    <div class="section-heading"><div><h1 style="font-size:23px;margin:0">نشانی‌های من</h1><p>نشانی‌های تحویل را مدیریت کنید تا هنگام خرید سریع‌تر سفارش دهید.</p></div><a class="text-link" href="{{ route('store.account.orders') }}">سفارش‌های من</a></div>
    @if(session()->has('address_success'))<div class="success-text" style="background:#ecfdf5;border-radius:10px;padding:12px;margin-bottom:15px">{{ session('address_success') }}</div>@endif
    <div style="display:grid;grid-template-columns:minmax(0,1fr) minmax(300px,.8fr);gap:18px;align-items:start">
        <section style="display:grid;gap:11px">
            @forelse($addresses as $address)
                <article style="border:1px solid {{ $address->is_default?'#c7d2fe':'#edf0f4' }};border-radius:16px;padding:17px;background:white" wire:key="address-{{ $address->id }}">
                    <div style="display:flex;justify-content:space-between;align-items:start;gap:12px">
                        <div><strong style="font-size:13px">{{ $address->title ?: 'نشانی' }}</strong>@if($address->is_default)<span style="font-size:10px;color:#4f46e5;background:#eef2ff;border-radius:7px;padding:4px 7px;margin-right:8px">پیش‌فرض</span>@endif
                            <p style="font-size:11px;color:#64748b;line-height:2;margin:8px 0 0">{{ $address->recipient_name }} · {{ $address->phone }}<br>{{ $address->province }}، {{ $address->city }}، {{ $address->address_line }}<br>کد پستی: {{ $address->postal_code ?: 'ثبت نشده' }}</p>
                        </div>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:end">
                            <button class="store-button light" type="button" wire:click="edit({{ $address->id }})">ویرایش</button>
                            @unless($address->is_default)<button class="store-button light" type="button" wire:click="setDefault({{ $address->id }})">پیش‌فرض</button>@endunless
                            <button class="store-button light" type="button" wire:click="delete({{ $address->id }})" wire:confirm="این نشانی حذف شود؟">حذف</button>
                        </div>
                    </div>
                </article>
            @empty
                <div class="empty-state">هنوز نشانی‌ای ثبت نکرده‌اید.</div>
            @endforelse
        </section>
        <section style="border:1px solid #edf0f4;border-radius:17px;padding:19px;background:white">
            <h2 style="font-size:14px;margin:0 0 14px">{{ $editingAddressId ? 'ویرایش نشانی' : 'افزودن نشانی جدید' }}</h2>
            <form wire:submit="save" style="display:grid;gap:10px">
                <div><label style="font-size:10px;color:#64748b">عنوان نشانی</label><input class="store-input" wire:model="title" placeholder="خانه یا محل کار">@error('title')<div class="error-text">{{ $message }}</div>@enderror</div>
                <div><label style="font-size:10px;color:#64748b">نام تحویل‌گیرنده</label><input class="store-input" wire:model="recipientName">@error('recipientName')<div class="error-text">{{ $message }}</div>@enderror</div>
                <div><label style="font-size:10px;color:#64748b">شماره موبایل</label><input class="store-input" dir="ltr" wire:model="phone">@error('phone')<div class="error-text">{{ $message }}</div>@enderror</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:9px"><div><label style="font-size:10px;color:#64748b">استان</label><input class="store-input" wire:model="province">@error('province')<div class="error-text">{{ $message }}</div>@enderror</div><div><label style="font-size:10px;color:#64748b">شهر</label><input class="store-input" wire:model="city">@error('city')<div class="error-text">{{ $message }}</div>@enderror</div></div>
                <div><label style="font-size:10px;color:#64748b">نشانی کامل</label><textarea class="store-input" style="height:85px;padding-top:11px" wire:model="addressLine"></textarea>@error('addressLine')<div class="error-text">{{ $message }}</div>@enderror</div>
                <div><label style="font-size:10px;color:#64748b">کد پستی</label><input class="store-input" dir="ltr" wire:model="postalCode">@error('postalCode')<div class="error-text">{{ $message }}</div>@enderror</div>
                <label style="display:flex;align-items:center;gap:8px;font-size:11px"><input type="checkbox" wire:model="isDefault"> نشانی پیش‌فرض من باشد</label>
                <button class="store-button dark" type="submit" wire:loading.attr="disabled">ذخیره نشانی</button>
                @if($editingAddressId)<button class="store-button light" type="button" wire:click="edit">انصراف از ویرایش</button>@endif
            </form>
        </section>
    </div>
    <style>@media(max-width:760px){.store-container>div[style*="grid-template-columns:minmax(0,1fr) minmax(300px,.8fr)"]{grid-template-columns:1fr!important}}</style>
</div>
