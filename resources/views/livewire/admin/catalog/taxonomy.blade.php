<div>
    <style>
        .tax-head{display:flex;justify-content:space-between;align-items:center;gap:15px;margin-bottom:20px}.tax-head h1{font-size:22px;margin:0}.tax-head p{font-size:11px;color:#94a3b8;margin:5px 0 0}.tax-tabs{display:flex;gap:8px;margin-bottom:18px}.tax-tab{border:1px solid #e2e8f0;background:#fff;border-radius:10px;padding:10px 18px;font:inherit;font-size:12px;cursor:pointer}.tax-tab.active{background:#312e81;color:white;border-color:#312e81}.tax-layout{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(290px,.7fr);gap:17px}.tax-panel{background:white;border:1px solid #e8edf4;border-radius:16px;padding:18px;min-width:0}.tax-panel h2{font-size:14px;margin:0 0 14px}.tax-list{display:grid;gap:9px}.tax-row{display:flex;align-items:center;justify-content:space-between;gap:12px;border:1px solid #edf0f4;border-radius:12px;padding:12px}.tax-row strong{font-size:12px}.tax-row small{display:block;color:#94a3b8;font-size:10px;margin-top:4px}.tax-actions{display:flex;gap:6px;flex-wrap:wrap}.tax-actions button{border:1px solid #e2e8f0;background:#fff;border-radius:8px;padding:7px 10px;font:inherit;font-size:10px;cursor:pointer}.tax-form{display:grid;gap:10px}.tax-form label{font-size:10px;color:#64748b;display:block;margin-bottom:5px}.tax-form input,.tax-form textarea,.tax-form select{width:100%;border:1px solid #dce3ed;border-radius:9px;padding:10px;font:inherit;font-size:11px;background:white}.tax-form textarea{min-height:75px}.tax-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}.tax-primary{border:0;background:#4f46e5;color:white;border-radius:10px;padding:11px 15px;font:inherit;font-size:11px;font-weight:700;cursor:pointer}.tax-muted{font-size:10px;color:#94a3b8}.tax-error{font-size:10px;color:#e11d48;margin-top:4px}.tax-preview{width:54px;height:54px;border-radius:10px;object-fit:cover;border:1px solid #e2e8f0}.tax-flash{background:#ecfdf5;color:#047857;border-radius:10px;padding:11px;margin-bottom:14px;font-size:11px}@media(max-width:850px){.tax-layout{grid-template-columns:1fr}}@media(max-width:520px){.tax-grid{grid-template-columns:1fr}.tax-head{align-items:flex-start;flex-direction:column}}
    </style>
    <div class="tax-head"><div><h1>دسته‌بندی‌ها و برندها</h1><p>ساختار مرتب محصولات، زیر‌دسته‌ها و هویت برندها را مدیریت کنید.</p></div></div>
    @if(session()->has('taxonomy_success'))<div class="tax-flash">{{ session('taxonomy_success') }}</div>@endif
    <div class="tax-tabs">
        <button type="button" class="tax-tab {{ $tab==='categories'?'active':'' }}" wire:click="$set('tab','categories')">دسته‌بندی‌ها</button>
        <button type="button" class="tax-tab {{ $tab==='brands'?'active':'' }}" wire:click="$set('tab','brands')">برندها</button>
    </div>

    @if($tab==='categories')
        <div class="tax-layout">
            <section class="tax-panel">
                <h2>فهرست دسته‌بندی‌ها</h2>
                <div class="tax-list">
                    @forelse($categories as $category)
                        <div class="tax-row" wire:key="category-{{ $category->id }}">
                            <div style="display:flex;align-items:center;gap:10px;min-width:0">
                                @if($category->image_path)<img class="tax-preview" src="{{ Storage::disk('public')->url($category->image_path) }}" alt="{{ $category->name }}">@else<div class="tax-preview" style="display:grid;place-items:center;background:#f8fafc">▦</div>@endif
                                <div><strong>{{ $category->parent?->name ? '↳ '.$category->name : $category->name }}</strong><small>{{ $category->slug }} · {{ $category->products_count }} محصول · {{ $category->children_count }} زیر‌دسته</small></div>
                            </div>
                            <div class="tax-actions"><button type="button" wire:click="editCategory({{ $category->id }})">ویرایش</button>@if($category->image_path)<button type="button" wire:click="removeCategoryImage({{ $category->id }})">حذف تصویر</button>@endif<button type="button" wire:click="deleteCategory({{ $category->id }})" wire:confirm="این دسته‌بندی حذف شود؟">حذف</button></div>
                        </div>
                    @empty<div class="tax-muted">هنوز دسته‌بندی‌ای ثبت نشده است.</div>@endforelse
                </div>
                @error('categoryDelete')<div class="tax-error">{{ $message }}</div>@enderror
            </section>
            <section class="tax-panel">
                <h2>{{ $editingCategoryId ? 'ویرایش دسته‌بندی' : 'افزودن دسته‌بندی' }}</h2>
                <form class="tax-form" wire:submit="saveCategory">
                    <div><label>نام دسته</label><input wire:model="categoryName" placeholder="مثلاً موبایل و تبلت">@error('categoryName')<div class="tax-error">{{ $message }}</div>@enderror</div>
                    <div><label>شناسه لاتین (Slug)</label><input dir="ltr" wire:model="categorySlug" placeholder="mobile-tablet">@error('categorySlug')<div class="tax-error">{{ $message }}</div>@enderror</div>
                    <div><label>دسته والد</label><select wire:model="categoryParentId"><option value="">دسته اصلی</option>@foreach($parentCategories as $parent)<option value="{{ $parent->id }}">{{ $parent->name }}</option>@endforeach</select>@error('categoryParentId')<div class="tax-error">{{ $message }}</div>@enderror</div>
                    <div><label>توضیحات</label><textarea wire:model="categoryDescription"></textarea></div>
                    <div class="tax-grid"><div><label>ترتیب نمایش</label><input type="number" min="0" wire:model="categorySortOrder"></div><label style="display:flex;align-items:center;gap:8px;margin:0"><input type="checkbox" wire:model="categoryActive" style="width:auto"> فعال باشد</label></div>
                    <div><label>تصویر دسته (حداکثر ۵ مگابایت)</label><input type="file" accept="image/jpeg,image/png,image/webp" wire:model="categoryImage">@error('categoryImage')<div class="tax-error">{{ $message }}</div>@enderror</div>
                    @if($categoryImage)<img class="tax-preview" src="{{ $categoryImage->temporaryUrl() }}" alt="پیش‌نمایش تصویر">@endif
                    <button class="tax-primary" type="submit" wire:loading.attr="disabled">ذخیره دسته‌بندی</button>
                    <button class="tax-tab" type="button" wire:click="editCategory">فرم جدید</button>
                </form>
            </section>
        </div>
    @else
        <div class="tax-layout">
            <section class="tax-panel">
                <h2>فهرست برندها</h2>
                <div class="tax-list">
                    @forelse($brands as $brand)
                        <div class="tax-row" wire:key="brand-{{ $brand->id }}">
                            <div style="display:flex;align-items:center;gap:10px">
                                @if($brand->logo_path)<img class="tax-preview" src="{{ Storage::disk('public')->url($brand->logo_path) }}" alt="{{ $brand->name }}">@else<div class="tax-preview" style="display:grid;place-items:center;background:#f8fafc">◇</div>@endif
                                <div><strong>{{ $brand->name }}</strong><small>{{ $brand->slug }} · {{ $brand->products_count }} محصول</small></div>
                            </div>
                            <div class="tax-actions"><button type="button" wire:click="editBrand({{ $brand->id }})">ویرایش</button>@if($brand->logo_path)<button type="button" wire:click="removeBrandLogo({{ $brand->id }})">حذف لوگو</button>@endif<button type="button" wire:click="deleteBrand({{ $brand->id }})" wire:confirm="این برند حذف شود؟">حذف</button></div>
                        </div>
                    @empty<div class="tax-muted">هنوز برندی ثبت نشده است.</div>@endforelse
                </div>
                @error('brandDelete')<div class="tax-error">{{ $message }}</div>@enderror
            </section>
            <section class="tax-panel">
                <h2>{{ $editingBrandId ? 'ویرایش برند' : 'افزودن برند' }}</h2>
                <form class="tax-form" wire:submit="saveBrand">
                    <div><label>نام برند</label><input wire:model="brandName" placeholder="نام برند">@error('brandName')<div class="tax-error">{{ $message }}</div>@enderror</div>
                    <div><label>شناسه لاتین (Slug)</label><input dir="ltr" wire:model="brandSlug" placeholder="brand-name">@error('brandSlug')<div class="tax-error">{{ $message }}</div>@enderror</div>
                    <div><label>توضیحات</label><textarea wire:model="brandDescription"></textarea></div>
                    <label style="display:flex;align-items:center;gap:8px;margin:0"><input type="checkbox" wire:model="brandActive" style="width:auto"> فعال باشد</label>
                    <div><label>لوگوی برند (حداکثر ۵ مگابایت)</label><input type="file" accept="image/jpeg,image/png,image/webp" wire:model="brandLogo">@error('brandLogo')<div class="tax-error">{{ $message }}</div>@enderror</div>
                    @if($brandLogo)<img class="tax-preview" src="{{ $brandLogo->temporaryUrl() }}" alt="پیش‌نمایش لوگو">@endif
                    <button class="tax-primary" type="submit" wire:loading.attr="disabled">ذخیره برند</button>
                    <button class="tax-tab" type="button" wire:click="editBrand">فرم جدید</button>
                </form>
            </section>
        </div>
    @endif
</div>
