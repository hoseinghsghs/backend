<?php

namespace App\Livewire\Admin\Catalog;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
class Taxonomy extends Component
{
    use WithFileUploads;

    public string $tab = 'categories';
    public ?int $editingCategoryId = null;
    public string $categoryName = '';
    public string $categorySlug = '';
    public string $categoryDescription = '';
    public ?int $categoryParentId = null;
    public int $categorySortOrder = 0;
    public bool $categoryActive = true;
    public $categoryImage = null;

    public ?int $editingBrandId = null;
    public string $brandName = '';
    public string $brandSlug = '';
    public string $brandDescription = '';
    public bool $brandActive = true;
    public $brandLogo = null;

    public function updatedCategoryName(): void
    {
        if ($this->categorySlug === '') {
            $this->categorySlug = Str::slug($this->categoryName);
        }
    }

    public function updatedBrandName(): void
    {
        if ($this->brandSlug === '') {
            $this->brandSlug = Str::slug($this->brandName);
        }
    }

    public function editCategory(?int $id = null): void
    {
        $this->resetValidation();
        $this->categoryImage = null;
        $this->editingCategoryId = $id;

        if (! $id) {
            $this->resetCategoryForm();
            return;
        }

        $category = Category::query()->findOrFail($id);
        $this->categoryName = $category->name;
        $this->categorySlug = $category->slug;
        $this->categoryDescription = (string) $category->description;
        $this->categoryParentId = $category->parent_id;
        $this->categorySortOrder = (int) $category->sort_order;
        $this->categoryActive = (bool) $category->is_active;
    }

    public function saveCategory(): void
    {
        $this->validate([
            'categoryName' => ['required', 'string', 'max:150'],
            'categorySlug' => ['required', 'string', 'max:180', Rule::unique('categories', 'slug')->ignore($this->editingCategoryId)],
            'categoryDescription' => ['nullable', 'string', 'max:10000'],
            'categoryParentId' => ['nullable', 'integer', 'exists:categories,id'],
            'categorySortOrder' => ['required', 'integer', 'min:0', 'max:65535'],
            'categoryActive' => ['boolean'],
            'categoryImage' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($this->categoryParentId) {
            $parent = Category::query()->findOrFail($this->categoryParentId);
            if ($parent->parent_id !== null || $parent->id === $this->editingCategoryId) {
                throw ValidationException::withMessages([
                    'categoryParentId' => 'فقط یک دسته اصلی می‌تواند والد زیر‌دسته باشد.',
                ]);
            }
        }

        if ($this->editingCategoryId) {
            $current = Category::query()->findOrFail($this->editingCategoryId);
            if ($current->children()->exists() && $this->categoryParentId !== null) {
                throw ValidationException::withMessages([
                    'categoryParentId' => 'دسته دارای زیر‌دسته نمی‌تواند به زیر‌دسته تبدیل شود.',
                ]);
            }
        }

        $category = Category::query()->updateOrCreate(
            ['id' => $this->editingCategoryId],
            [
                'name' => trim($this->categoryName),
                'slug' => trim($this->categorySlug),
                'description' => $this->categoryDescription ?: null,
                'parent_id' => $this->categoryParentId,
                'sort_order' => $this->categorySortOrder,
                'is_active' => $this->categoryActive,
            ],
        );

        if ($this->categoryImage) {
            $newPath = $this->categoryImage->storePublicly('categories/'.$category->id, 'public');
            $oldPath = $category->image_path;
            $category->update(['image_path' => $newPath]);
            if ($oldPath && $oldPath !== $newPath) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        session()->flash('taxonomy_success', 'دسته‌بندی ذخیره شد.');
        $this->resetCategoryForm();
    }

    public function deleteCategory(int $id): void
    {
        $category = Category::query()->findOrFail($id);
        if ($category->children()->exists() || $category->products()->exists()) {
            throw ValidationException::withMessages([
                'categoryDelete' => 'این دسته هنوز زیر‌دسته یا محصول دارد؛ ابتدا آن‌ها را منتقل کنید.',
            ]);
        }

        if ($category->image_path) {
            Storage::disk('public')->delete($category->image_path);
        }
        $category->delete();
        session()->flash('taxonomy_success', 'دسته‌بندی حذف شد.');
    }

    public function removeCategoryImage(int $id): void
    {
        $category = Category::query()->findOrFail($id);
        if ($category->image_path) {
            Storage::disk('public')->delete($category->image_path);
            $category->update(['image_path' => null]);
        }
        session()->flash('taxonomy_success', 'تصویر دسته حذف شد.');
    }

    public function editBrand(?int $id = null): void
    {
        $this->resetValidation();
        $this->brandLogo = null;
        $this->editingBrandId = $id;

        if (! $id) {
            $this->resetBrandForm();
            return;
        }

        $brand = Brand::query()->findOrFail($id);
        $this->brandName = $brand->name;
        $this->brandSlug = $brand->slug;
        $this->brandDescription = (string) $brand->description;
        $this->brandActive = (bool) $brand->is_active;
    }

    public function saveBrand(): void
    {
        $this->validate([
            'brandName' => ['required', 'string', 'max:150'],
            'brandSlug' => ['required', 'string', 'max:180', Rule::unique('brands', 'slug')->ignore($this->editingBrandId)],
            'brandDescription' => ['nullable', 'string', 'max:10000'],
            'brandActive' => ['boolean'],
            'brandLogo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $brand = Brand::query()->updateOrCreate(
            ['id' => $this->editingBrandId],
            [
                'name' => trim($this->brandName),
                'slug' => trim($this->brandSlug),
                'description' => $this->brandDescription ?: null,
                'is_active' => $this->brandActive,
            ],
        );

        if ($this->brandLogo) {
            $newPath = $this->brandLogo->storePublicly('brands/'.$brand->id, 'public');
            $oldPath = $brand->logo_path;
            $brand->update(['logo_path' => $newPath]);
            if ($oldPath && $oldPath !== $newPath) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        session()->flash('taxonomy_success', 'برند ذخیره شد.');
        $this->resetBrandForm();
    }

    public function deleteBrand(int $id): void
    {
        $brand = Brand::query()->findOrFail($id);
        if ($brand->products()->exists()) {
            throw ValidationException::withMessages([
                'brandDelete' => 'این برند به محصول متصل است؛ برای توقف نمایش آن را غیرفعال کنید.',
            ]);
        }

        if ($brand->logo_path) {
            Storage::disk('public')->delete($brand->logo_path);
        }
        $brand->delete();
        session()->flash('taxonomy_success', 'برند حذف شد.');
    }

    public function removeBrandLogo(int $id): void
    {
        $brand = Brand::query()->findOrFail($id);
        if ($brand->logo_path) {
            Storage::disk('public')->delete($brand->logo_path);
            $brand->update(['logo_path' => null]);
        }
        session()->flash('taxonomy_success', 'لوگوی برند حذف شد.');
    }

    private function resetCategoryForm(): void
    {
        $this->reset(['editingCategoryId', 'categoryName', 'categorySlug', 'categoryDescription',
            'categoryParentId', 'categoryImage']);
        $this->categorySortOrder = 0;
        $this->categoryActive = true;
        $this->resetValidation();
    }

    private function resetBrandForm(): void
    {
        $this->reset(['editingBrandId', 'brandName', 'brandSlug', 'brandDescription', 'brandLogo']);
        $this->brandActive = true;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.catalog.taxonomy', [
            'categories' => Category::query()->with('parent')->withCount(['children', 'products'])
                ->orderBy('sort_order')->orderBy('name')->get(),
            'parentCategories' => Category::query()->whereNull('parent_id')
                ->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'brands' => Brand::query()->withCount('products')->orderBy('name')->get(),
        ]);
    }
}
