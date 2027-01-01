<div>
    <style>
        .form-head{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:22px}.form-head h1{font-size:22px;margin:0 0 5px}.form-head p{font-size:12px;color:#64748b;margin:0}.form-grid{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(260px,.8fr);gap:18px;align-items:start}.form-card{background:#fff;border:1px solid #e8edf4;border-radius:17px;padding:22px;margin-bottom:16px}.form-card h2{font-size:14px;margin:0 0 18px}.form-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}.form-group{min-width:0}.form-group.full{grid-column:1/-1}.form-label{display:block;font-size:11px;font-weight:700;color:#475569;margin-bottom:7px}.form-control{width:100%;min-height:43px;border:1px solid #dfe6ef;border-radius:10px;padding:9px 11px;background:#fff;font:inherit;font-size:12px;outline:none}.form-control:focus{border-color:#818cf8;box-shadow:0 0 0 3px #6366f11a}.form-textarea{min-height:100px;resize:vertical}.form-error{font-size:10px;color:#dc2626;margin-top:5px}.hint{font-size:10px;color:#94a3b8;margin-top:5px}.variant-card{border:1px solid #e8edf4;border-radius:14px;padding:16px;margin-top:13px;background:#fcfdff}.variant-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}.variant-head strong{font-size:12px}.variant-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.toggle-line{display:flex;align-items:center;gap:8px;font-size:11px;color:#475569;margin-top:13px}.form-actions{display:flex;gap:9px;justify-content:flex-end;margin-top:18px}.checkline{display:flex;gap:8px;align-items:center;font-size:12px;color:#475569;margin-top:12px}.required{color:#e11d48}@media(max-width:850px){.form-grid{grid-template-columns:1fr}}@media(max-width:560px){.form-fields,.variant-grid{grid-template-columns:1fr}.form-head{align-items:flex-start;flex-direction:column}}
    </style>
    <div class="form-head">
        <div><h1>{{ $productId ? 'ویرایش محصول' : 'ثبت محصول جدید' }}</h1><p>اطلاعات پایه و حداقل یک تنوع برای محصول تعریف کنید.</p></div>
        <a class="secondary-btn" href="{{ route('admin.products.index') }}">بازگشت به فهرست</a>
    </div>

    <form wire:submit="save">
        <div class="form-grid">
            <div>
                <section class="form-card">
                    <h2>اطلاعات اصلی محصول</h2>
                    <div class="form-fields">
                        <div class="form-group">
                            <label class="form-label">نام محصول <span class="required">*</span></label>
                            <input class="form-control" wire:model="name" placeholder="مثلاً گوشی موبایل">
                            @error('name')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label">نامک (Slug) <span class="required">*</span></label>
                            <input class="form-control" dir="ltr" wire:model="slug" placeholder="mobile-phone">
                            @error('slug')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-group full">
                            <label class="form-label">توضیح کوتاه</label>
                            <input class="form-control" wire:model="shortDescription" placeholder="معرفی کوتاه محصول">
                            @error('shortDescription')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-group full">
                            <label class="form-label">توضیحات کامل</label>
                            <textarea class="form-control form-textarea" wire:model="description" placeholder="مشخصات و توضیحات محصول..."></textarea>
                            @error('description')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </section>

                <section class="form-card">
                    <div class="variant-head"><h2 style="margin:0">تنوع‌های محصول</h2><button class="secondary-btn" type="button" wire:click="addVariant">＋ افزودن تنوع</button></div>
                    <p class="hint">هر محصول حداقل یک تنوع دارد. قیمت و SKU برای هر تنوع جداگانه ذخیره می‌شود. موجودی تنوع‌های قبلی از بخش انبار تغییر می‌کند.</p>
                    @foreach($variants as $index => $variant)
                        <div class="variant-card" wire:key="variant-{{ $variant['id'] ?? 'new-'.$index }}">
                            <div class="variant-head">
                                <strong>تنوع شماره {{ $index + 1 }} {{ !empty($variant['id']) ? '· ثبت‌شده' : '· جدید' }}</strong>
                                @if(empty($variant['id']))
                                    <button class="danger-btn" type="button" wire:click="removeVariant({{ $index }})">حذف این تنوع</button>
                                @endif
                            </div>
                            <div class="variant-grid">
                                <div class="form-group"><label class="form-label">نام تنوع</label><input class="form-control" wire:model="variants.{{ $index }}.name" placeholder="مثلاً مشکی / ۲۵۶ گیگ"></div>
                                <div class="form-group"><label class="form-label">SKU <span class="required">*</span></label><input class="form-control" dir="ltr" wire:model="variants.{{ $index }}.sku" placeholder="PHONE-BLK-256">@error("variants.$index.sku")<div class="form-error">{{ $message }}</div>@enderror</div>
                                <div class="form-group"><label class="form-label">بارکد</label><input class="form-control" dir="ltr" wire:model="variants.{{ $index }}.barcode">@error("variants.$index.barcode")<div class="form-error">{{ $message }}</div>@enderror</div>
                                <div class="form-group"><label class="form-label">قیمت فروش (تومان) <span class="required">*</span></label><input class="form-control" inputmode="numeric" wire:model="variants.{{ $index }}.price" placeholder="12500000">@error("variants.$index.price")<div class="form-error">{{ $message }}</div>@enderror</div>
                                <div class="form-group"><label class="form-label">قیمت قبل از تخفیف (تومان)</label><input class="form-control" inputmode="numeric" wire:model="variants.{{ $index }}.compare_at_price">@error("variants.$index.compare_at_price")<div class="form-error">{{ $message }}</div>@enderror</div>
                                <div class="form-group"><label class="form-label">قیمت خرید (تومان)</label><input class="form-control" inputmode="numeric" wire:model="variants.{{ $index }}.cost_price">@error("variants.$index.cost_price")<div class="form-error">{{ $message }}</div>@enderror</div>
                                @if(empty($variant['id']))
                                    <div class="form-group"><label class="form-label">موجودی اولیه</label><input class="form-control" inputmode="numeric" wire:model="variants.{{ $index }}.initial_stock">@error("variants.$index.initial_stock")<div class="form-error">{{ $message }}</div>@enderror</div>
                                @else
                                    <div class="form-group"><label class="form-label">موجودی فعلی انبار اصلی</label><input class="form-control" value="{{ App\Support\PersianFormat::number($variant['current_stock'] ?? 0) }}" disabled><div class="hint">برای تغییر موجودی از بخش انبار استفاده می‌شود.</div></div>
                                @endif
                                @if($attributesList->isNotEmpty())
                                    @foreach($attributesList as $attribute)
                                        <div class="form-group">
                                            <label class="form-label">{{ $attribute->name }}</label>
                                            <select class="form-control" wire:model="variants.{{ $index }}.attributes.{{ $attribute->id }}">
                                                <option value="">انتخاب نشده</option>
                                                @foreach($attribute->values as $value)
                                                    <option value="{{ $value->id }}">{{ $value->value }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                            <label class="toggle-line"><input type="checkbox" wire:model="variants.{{ $index }}.is_active"> این تنوع فعال و قابل فروش باشد</label>
                            @error("variants.$index")<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                    @error('variants')<div class="form-error">{{ $message }}</div>@enderror
                </section>
            </div>

            <aside>
                <section class="form-card">
                    <h2>انتشار و دسته‌بندی</h2>
                    <label class="form-label">دسته‌بندی</label>
                    <select class="form-control" wire:model="categoryId"><option value="">بدون دسته‌بندی</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>
                    @error('categoryId')<div class="form-error">{{ $message }}</div>@enderror
                    <label class="form-label" style="margin-top:15px">برند</label>
                    <select class="form-control" wire:model="brandId"><option value="">بدون برند</option>@foreach($brands as $brand)<option value="{{ $brand->id }}">{{ $brand->name }}</option>@endforeach</select>
                    @error('brandId')<div class="form-error">{{ $message }}</div>@enderror
                    <label class="checkline"><input type="checkbox" wire:model="isActive"> محصول فعال و قابل نمایش باشد</label>
                </section>
                <section class="form-card">
                    <h2>تنظیمات موتور جست‌وجو</h2>
                    <label class="form-label">عنوان سئو</label>
                    <input class="form-control" wire:model="metaTitle" maxlength="180">
                    @error('metaTitle')<div class="form-error">{{ $message }}</div>@enderror
                    <label class="form-label" style="margin-top:14px">توضیحات سئو</label>
                    <textarea class="form-control form-textarea" wire:model="metaDescription" maxlength="320"></textarea>
                    @error('metaDescription')<div class="form-error">{{ $message }}</div>@enderror
                </section>
            </aside>
        </div>

        @if($productId)
            <livewire:admin.products.images :product-id="$productId" />
        @endif

        <div class="form-actions">
            <a class="secondary-btn" href="{{ route('admin.products.index') }}">انصراف</a>
            <button class="primary-btn" type="submit" wire:loading.attr="disabled" wire:target="save"><span wire:loading.remove wire:target="save">ذخیره محصول</span><span wire:loading wire:target="save">در حال ذخیره...</span></button>
        </div>
    </form>
</div>
