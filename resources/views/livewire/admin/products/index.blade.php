<div>
    <style>
        .page-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:24px}.page-head h1{font-size:23px;margin:0 0 6px}.page-head p{margin:0;color:#64748b;font-size:12px}.primary-btn,.secondary-btn,.danger-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:11px;padding:11px 16px;font:inherit;font-size:12px;font-weight:700;text-decoration:none;cursor:pointer}.primary-btn{background:#4f46e5;color:#fff}.secondary-btn{background:#eef2ff;color:#4338ca}.danger-btn{background:#fff1f2;color:#be123c}.toolbar{display:flex;gap:12px;margin-bottom:16px}.field-control{height:44px;border:1px solid #e2e8f0;border-radius:11px;padding:0 13px;background:#fff;font:inherit;font-size:12px;min-width:0}.toolbar input{flex:1}.panel-card{background:#fff;border:1px solid #e8edf4;border-radius:17px;overflow:hidden}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:720px}th,td{text-align:right;padding:14px 18px;border-bottom:1px solid #f1f4f8;font-size:12px}th{background:#fbfcfe;color:#94a3b8;font-weight:600}.product-cell{display:flex;align-items:center;gap:11px}.product-thumb{width:42px;height:42px;object-fit:cover;border-radius:10px;background:#f1f5f9}.product-fallback{display:grid;place-items:center;color:#818cf8;font-size:17px}.product-title{font-weight:700;color:#1e293b}.subtle{font-size:10px;color:#94a3b8;margin-top:3px}.pill{display:inline-flex;border-radius:30px;padding:5px 9px;background:#ecfdf5;color:#059669;font-size:10px}.pill.off{background:#fff7ed;color:#c2410c}.actions{display:flex;gap:7px;align-items:center}.empty-state{text-align:center;padding:45px 20px;color:#94a3b8;font-size:12px}.flash{padding:12px 15px;border-radius:11px;background:#ecfdf5;color:#047857;font-size:12px;margin-bottom:15px}.pagination{padding:14px 18px}
        @media(max-width:650px){.page-head{align-items:flex-start;flex-direction:column}.toolbar{flex-direction:column}.toolbar .field-control{width:100%}}
    </style>
    <div class="page-head">
        <div><h1>محصولات فروشگاه</h1><p>مدیریت اطلاعات، تنوع‌ها و وضعیت انتشار محصولات</p></div>
        <a class="primary-btn" href="{{ route('admin.products.create') }}">＋ افزودن محصول</a>
    </div>

    @if (session()->has('success'))
        <div class="flash">{{ session('success') }}</div>
    @endif

    <div class="toolbar">
        <input class="field-control" type="search" wire:model.live.debounce.350ms="search" placeholder="جست‌وجو بر اساس نام یا شناسه محصول...">
        <select class="field-control" wire:model.live="status">
            <option value="all">همه محصولات</option>
            <option value="active">فقط فعال</option>
            <option value="inactive">فقط غیرفعال</option>
        </select>
    </div>

    <section class="panel-card">
        @if($products->isEmpty())
            <div class="empty-state">محصولی پیدا نشد. برای شروع، اولین محصول فروشگاه را ثبت کنید.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>محصول</th><th>دسته‌بندی / برند</th><th>تعداد تنوع</th><th>کمترین قیمت</th><th>وضعیت</th><th>عملیات</th></tr></thead>
                    <tbody>
                    @foreach($products as $product)
                        <tr wire:key="product-{{ $product->id }}">
                            <td>
                                <div class="product-cell">
                                    @if($product->images->first())
                                        <img class="product-thumb" src="{{ asset('storage/'.$product->images->first()->path) }}" alt="{{ $product->name }}">
                                    @else
                                        <div class="product-thumb product-fallback">▦</div>
                                    @endif
                                    <div><div class="product-title">{{ $product->name }}</div><div class="subtle">{{ $product->slug }}</div></div>
                                </div>
                            </td>
                            <td>{{ $product->category?->name ?? '—' }}<div class="subtle">{{ $product->brand?->name ?? 'بدون برند' }}</div></td>
                            <td>{{ App\Support\PersianFormat::number($product->variants_count) }}</td>
                            <td>{{ App\Support\PersianFormat::number((int) $product->min_price) }} تومان</td>
                            <td><span class="pill {{ $product->is_active ? '' : 'off' }}">{{ $product->is_active ? 'فعال' : 'غیرفعال' }}</span></td>
                            <td><div class="actions">
                                <a class="secondary-btn" href="{{ route('admin.products.edit', $product) }}">ویرایش</a>
                                <button class="danger-btn" type="button" wire:click="delete({{ $product->id }})" wire:confirm="محصول به سطل زباله منتقل شود؟">حذف</button>
                            </div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $products->links() }}</div>
        @endif
    </section>
</div>
