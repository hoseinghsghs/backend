<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminTaxonomyController extends Controller
{
    public function categories(): JsonResponse
    {
        $categories = Category::query()
            ->with(['children' => fn ($query) => $query->orderBy('sort_order')->orderBy('name')])
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $categories->map(fn (Category $category) => $this->categoryPayload($category))->values()]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $data = $this->validateCategory($request);
        $category = Category::create($data);

        return response()->json(['data' => $this->categoryPayload($category->load('children'))], 201);
    }

    public function updateCategory(Request $request, int $id): JsonResponse
    {
        $category = Category::query()->findOrFail($id);
        $data = $this->validateCategory($request, $category);
        $category->update($data);

        return response()->json(['data' => $this->categoryPayload($category->fresh('children'))]);
    }

    public function destroyCategory(int $id): JsonResponse
    {
        $category = Category::query()->findOrFail($id);
        if ($category->children()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'ابتدا زیر‌دسته‌های این دسته را حذف یا جابه‌جا کنید.',
            ]);
        }

        $category->delete();

        return response()->json(['message' => 'دسته‌بندی حذف شد.']);
    }

    public function brands(): JsonResponse
    {
        $brands = Brand::query()->orderBy('name')->get();

        return response()->json(['data' => $brands->map(fn (Brand $brand) => $this->brandPayload($brand))->values()]);
    }

    public function storeBrand(Request $request): JsonResponse
    {
        $brand = Brand::create($this->validateBrand($request));

        return response()->json(['data' => $this->brandPayload($brand)], 201);
    }

    public function updateBrand(Request $request, int $id): JsonResponse
    {
        $brand = Brand::query()->findOrFail($id);
        $brand->update($this->validateBrand($request, $brand));

        return response()->json(['data' => $this->brandPayload($brand->fresh())]);
    }

    public function destroyBrand(int $id): JsonResponse
    {
        Brand::query()->findOrFail($id)->delete();

        return response()->json(['message' => 'برند حذف شد.']);
    }

    private function validateCategory(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:180', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:10000'],
            'image_path' => ['nullable', 'string', 'max:2048'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ]);

        if (array_key_exists('parent_id', $data) && $data['parent_id'] !== null) {
            $parent = Category::query()->findOrFail($data['parent_id']);
            if ($parent->parent_id !== null) {
                throw ValidationException::withMessages([
                    'parent_id' => 'در این نسخه فقط دو سطح دسته‌بندی پشتیبانی می‌شود.',
                ]);
            }
            if ($category && $parent->id === $category->id) {
                throw ValidationException::withMessages([
                    'parent_id' => 'یک دسته نمی‌تواند والد خودش باشد.',
                ]);
            }
        }

        if ($category && $category->parent_id === null && $category->children()->exists()
            && array_key_exists('parent_id', $data) && $data['parent_id'] !== null) {
            throw ValidationException::withMessages([
                'parent_id' => 'دسته‌ای که زیر‌دسته دارد نمی‌تواند به زیر‌دسته تبدیل شود.',
            ]);
        }

        return $data;
    }

    private function validateBrand(Request $request, ?Brand $brand = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:180', Rule::unique('brands', 'slug')->ignore($brand?->id)],
            'description' => ['nullable', 'string', 'max:10000'],
            'logo_path' => ['nullable', 'string', 'max:2048'],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function categoryPayload(Category $category): array
    {
        return [
            'id' => $category->id,
            'parent_id' => $category->parent_id,
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description,
            'image_path' => $category->image_path,
            'sort_order' => $category->sort_order,
            'is_active' => (bool) $category->is_active,
            'children' => $category->children?->map(fn (Category $child) => [
                'id' => $child->id,
                'parent_id' => $child->parent_id,
                'name' => $child->name,
                'slug' => $child->slug,
                'description' => $child->description,
                'image_path' => $child->image_path,
                'sort_order' => $child->sort_order,
                'is_active' => (bool) $child->is_active,
            ])->values() ?? [],
        ];
    }

    private function brandPayload(Brand $brand): array
    {
        return [
            'id' => $brand->id,
            'name' => $brand->name,
            'slug' => $brand->slug,
            'description' => $brand->description,
            'logo_path' => $brand->logo_path,
            'is_active' => (bool) $brand->is_active,
        ];
    }
}
