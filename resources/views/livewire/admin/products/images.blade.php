<div class="form-card" style="margin-top:16px">
    <style>
        .gallery-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(145px,1fr));gap:12px;margin-top:16px}.gallery-item{border:1px solid #e8edf4;border-radius:13px;padding:9px;background:#fff}.gallery-item img{width:100%;height:125px;object-fit:cover;border-radius:9px;background:#f1f5f9}.gallery-actions{display:flex;flex-wrap:wrap;gap:5px;margin-top:8px}.gallery-actions button{border:0;border-radius:7px;padding:6px 8px;font:inherit;font-size:10px;cursor:pointer;background:#eef2ff;color:#4338ca}.gallery-actions button.remove{background:#fff1f2;color:#be123c}.gallery-primary{font-size:10px;color:#059669;margin-top:6px}.upload-grid{display:grid;grid-template-columns:1fr 1fr auto;gap:10px;align-items:end}.upload-label{display:block;font-size:11px;font-weight:700;color:#475569;margin-bottom:6px}.upload-control{width:100%;min-height:42px;border:1px solid #dfe6ef;border-radius:9px;padding:8px;font:inherit;font-size:11px;background:white}.upload-note{font-size:10px;color:#94a3b8;margin-top:5px}@media(max-width:650px){.upload-grid{grid-template-columns:1fr}.gallery-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    </style>
    <h2>تصاویر محصول</h2>
    <p class="hint">تصویر اصلی محصول و تصاویر اختصاصی هر تنوع را جداگانه مدیریت کن. فرمت‌های JPG، PNG و WebP تا ۵ مگابایت پشتیبانی می‌شوند.</p>

    @if(session()->has('image_success'))<div class="flash">{{ session('image_success') }}</div>@endif

    <div class="upload-grid">
        <div>
            <label class="upload-label">انتساب تصویر</label>
            <select class="upload-control" wire:model="variantId">
                <option value="">تصاویر عمومی محصول</option>
                @foreach($product->variants as $variant)
                    <option value="{{ $variant->id }}">تنوع: {{ $variant->name ?: $variant->sku }}</option>
                @endforeach
            </select>
            @error('variantId')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="upload-label">متن جایگزین تصویر</label>
            <input class="upload-control" wire:model="altText" placeholder="توضیح کوتاه تصویر">
            @error('altText')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="upload-label">انتخاب فایل</label>
            <input class="upload-control" type="file" accept="image/jpeg,image/png,image/webp" wire:model="image">
            @error('image')<div class="form-error">{{ $message }}</div>@enderror
            <button class="primary-btn" style="margin-top:8px;width:100%" type="button" wire:click="upload" wire:loading.attr="disabled" wire:target="upload,image">
                <span wire:loading.remove wire:target="upload">بارگذاری تصویر</span>
                <span wire:loading wire:target="upload,image">در حال بارگذاری...</span>
            </button>
        </div>
    </div>

    <h3 style="font-size:12px;margin:22px 0 8px">تصاویر عمومی محصول</h3>
    @if($product->images->isEmpty())
        <p class="hint">هنوز تصویری برای محصول ثبت نشده است.</p>
    @else
        <div class="gallery-grid">
            @foreach($product->images as $image)
                <div class="gallery-item" wire:key="product-image-{{ $image->id }}">
                    <img src="{{ asset('storage/'.$image->path) }}" alt="{{ $image->alt_text ?: $product->name }}">
                    @if($image->is_primary)<div class="gallery-primary">★ تصویر اصلی</div>@endif
                    <div class="gallery-actions">
                        @unless($image->is_primary)<button type="button" wire:click="makePrimary({{ $image->id }})">اصلی‌کردن</button>@endunless
                        <button type="button" wire:click="move({{ $image->id }}, 'up')">↑</button>
                        <button type="button" wire:click="move({{ $image->id }}, 'down')">↓</button>
                        <button class="remove" type="button" wire:click="delete({{ $image->id }})" wire:confirm="این تصویر حذف شود؟">حذف</button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if($variantImages->isNotEmpty())
        <h3 style="font-size:12px;margin:24px 0 8px">تصاویر اختصاصی تنوع‌ها</h3>
        <div class="gallery-grid">
            @foreach($variantImages as $image)
                <div class="gallery-item" wire:key="variant-image-{{ $image->id }}">
                    <img src="{{ asset('storage/'.$image->path) }}" alt="{{ $image->alt_text ?: $image->productVariant?->name }}">
                    <div class="subtle">{{ $image->productVariant?->name ?: $image->productVariant?->sku }}</div>
                    @if($image->is_primary)<div class="gallery-primary">★ تصویر اصلی تنوع</div>@endif
                    <div class="gallery-actions">
                        @unless($image->is_primary)<button type="button" wire:click="makePrimary({{ $image->id }})">اصلی‌کردن</button>@endunless
                        <button type="button" wire:click="move({{ $image->id }}, 'up')">↑</button>
                        <button type="button" wire:click="move({{ $image->id }}, 'down')">↓</button>
                        <button class="remove" type="button" wire:click="delete({{ $image->id }})" wire:confirm="این تصویر حذف شود؟">حذف</button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
