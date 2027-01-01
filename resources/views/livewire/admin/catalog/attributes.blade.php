<div>
    <style>
        .attr-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}.attr-head h1{font-size:22px;margin:0}.attr-head p{font-size:11px;color:#94a3b8;margin:5px 0 0}.attr-layout{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(320px,.9fr);gap:17px}.attr-panel{background:white;border:1px solid #e8edf4;border-radius:16px;padding:18px;min-width:0}.attr-panel h2{font-size:14px;margin:0 0 14px}.attr-list{display:grid;gap:10px}.attr-card{border:1px solid #edf0f4;border-radius:12px;padding:13px}.attr-card-head{display:flex;justify-content:space-between;align-items:center;gap:10px}.attr-card strong{font-size:12px}.attr-card small{display:block;color:#94a3b8;font-size:10px;margin-top:3px}.attr-pills{display:flex;gap:6px;flex-wrap:wrap;margin-top:10px}.attr-pill{border-radius:8px;background:#f1f5f9;padding:5px 8px;font-size:10px;color:#475569}.attr-actions{display:flex;gap:6px}.attr-actions button{border:1px solid #e2e8f0;background:white;border-radius:8px;padding:7px 10px;font:inherit;font-size:10px;cursor:pointer}.attr-form{display:grid;gap:10px}.attr-form label{display:block;font-size:10px;color:#64748b;margin-bottom:5px}.attr-form input,.attr-form select{width:100%;height:39px;border:1px solid #dce3ed;border-radius:9px;padding:0 10px;font:inherit;font-size:11px}.attr-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}.attr-value{display:grid;grid-template-columns:1fr 1fr 100px 36px;gap:7px;align-items:end;border:1px solid #edf0f4;padding:10px;border-radius:10px}.attr-btn{border:0;background:#4f46e5;color:white;border-radius:10px;padding:11px 15px;font:inherit;font-size:11px;font-weight:700;cursor:pointer}.attr-muted{font-size:10px;color:#94a3b8}.attr-error{font-size:10px;color:#e11d48;margin-top:4px}.attr-flash{background:#ecfdf5;color:#047857;border-radius:10px;padding:11px;margin-bottom:14px;font-size:11px}@media(max-width:850px){.attr-layout{grid-template-columns:1fr}}@media(max-width:520px){.attr-grid{grid-template-columns:1fr}.attr-value{grid-template-columns:1fr 1fr}.attr-head{align-items:flex-start;flex-direction:column}}
    </style>
    <div class="attr-head"><div><h1>ویژگی‌ها و مقادیر</h1><p>ویژگی‌هایی مانند رنگ، حافظه و اندازه را برای ساخت تنوع محصولات تعریف کنید.</p></div></div>
    @if(session()->has('attribute_success'))<div class="attr-flash">{{ session('attribute_success') }}</div>@endif
    <div class="attr-layout">
        <section class="attr-panel">
            <h2>ویژگی‌های تعریف‌شده</h2>
            <div class="attr-list">
                @forelse($attributes as $attribute)
                    <article class="attr-card" wire:key="attribute-{{ $attribute->id }}">
                        <div class="attr-card-head"><div><strong>{{ $attribute->name }}</strong><small>{{ $attribute->slug }} · {{ $attribute->values_count }} مقدار · {{ $attribute->is_filterable ? 'قابل فیلتر' : 'غیرقابل فیلتر' }}</small></div>
                            <div class="attr-actions"><button type="button" wire:click="edit({{ $attribute->id }})">ویرایش</button><button type="button" wire:click="delete({{ $attribute->id }})" wire:confirm="این ویژگی حذف شود؟">حذف</button></div>
                        </div>
                        <div class="attr-pills">@foreach($attribute->values as $value)<span class="attr-pill">{{ $value->value }}</span>@endforeach</div>
                    </article>
                @empty<div class="attr-muted">هنوز ویژگی‌ای ثبت نشده است.</div>@endforelse
            </div>
            @error('attributeDelete')<div class="attr-error">{{ $message }}</div>@enderror
        </section>
        <section class="attr-panel">
            <h2>{{ $editingAttributeId ? 'ویرایش ویژگی' : 'افزودن ویژگی' }}</h2>
            <form class="attr-form" wire:submit="save">
                <div class="attr-grid">
                    <div><label>نام ویژگی</label><input wire:model="name" placeholder="مثلاً رنگ">@error('name')<div class="attr-error">{{ $message }}</div>@enderror</div>
                    <div><label>شناسه لاتین</label><input dir="ltr" wire:model="slug" placeholder="color">@error('slug')<div class="attr-error">{{ $message }}</div>@enderror</div>
                </div>
                <div class="attr-grid">
                    <div><label>نوع نمایش</label><select wire:model="displayType"><option value="text">متنی</option><option value="color">رنگ</option><option value="button">دکمه‌ای</option></select></div>
                    <div><label>ترتیب نمایش</label><input type="number" min="0" wire:model="sortOrder"></div>
                </div>
                <label style="display:flex;align-items:center;gap:8px;margin:0"><input type="checkbox" wire:model="isFilterable" style="width:auto;height:auto"> در فیلتر محصولات نمایش داده شود</label>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:7px"><strong style="font-size:12px">مقادیر ویژگی</strong><button class="attr-actions" type="button" wire:click="addValue">افزودن مقدار +</button></div>
                @foreach($values as $index => $value)
                    <div class="attr-value" wire:key="attribute-value-{{ $index }}">
                        <div><label>مقدار</label><input wire:model="values.{{ $index }}.value" placeholder="مثلاً مشکی">@error("values.$index.value")<div class="attr-error">{{ $message }}</div>@enderror</div>
                        <div><label>شناسه لاتین</label><input dir="ltr" wire:model="values.{{ $index }}.slug" placeholder="black">@error("values.$index.slug")<div class="attr-error">{{ $message }}</div>@enderror</div>
                        <div><label>کد رنگ</label><input dir="ltr" wire:model="values.{{ $index }}.color_code" placeholder="#000000"></div>
                        <button type="button" class="attr-actions" wire:click="removeValue({{ $index }})">×</button>
                    </div>
                @endforeach
                <button class="attr-btn" type="submit" wire:loading.attr="disabled">ذخیره ویژگی</button>
                <button class="attr-actions" type="button" wire:click="edit">فرم جدید</button>
            </form>
        </section>
    </div>
</div>
