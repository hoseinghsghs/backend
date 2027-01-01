<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AdminTaxonomyMediaController extends Controller
{
    public function uploadCategoryImage(Request $request, int $id): JsonResponse
    {
        $category = Category::query()->findOrFail($id);
        $data = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        return $this->replaceMedia($category, $data['image'], 'image_path', 'categories/'.$category->id, 'image_url');
    }

    public function deleteCategoryImage(int $id): JsonResponse
    {
        return $this->deleteMedia(Category::query()->findOrFail($id), 'image_path');
    }

    public function uploadBrandLogo(Request $request, int $id): JsonResponse
    {
        $brand = Brand::query()->findOrFail($id);
        $data = $request->validate([
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        return $this->replaceMedia($brand, $data['logo'], 'logo_path', 'brands/'.$brand->id, 'logo_url');
    }

    public function deleteBrandLogo(int $id): JsonResponse
    {
        return $this->deleteMedia(Brand::query()->findOrFail($id), 'logo_path');
    }

    private function replaceMedia($model, $file, string $column, string $directory, string $urlKey): JsonResponse
    {
        $newPath = $file->storePublicly($directory, 'public');
        if (! $newPath) {
            throw new \RuntimeException('ذخیره فایل با خطا مواجه شد.');
        }

        $oldPath = $model->{$column};
        try {
            DB::transaction(function () use ($model, $column, $newPath) {
                $locked = $model->newQuery()->lockForUpdate()->findOrFail($model->getKey());
                $locked->update([$column => $newPath]);
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($newPath);
            throw $exception;
        }

        if ($oldPath && $oldPath !== $newPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return response()->json([
            'data' => [
                'id' => $model->id,
                $column => $newPath,
                $urlKey => Storage::disk('public')->url($newPath),
            ],
        ]);
    }

    private function deleteMedia($model, string $column): JsonResponse
    {
        $oldPath = $model->{$column};
        if ($oldPath) {
            DB::transaction(function () use ($model, $column) {
                $locked = $model->newQuery()->lockForUpdate()->findOrFail($model->getKey());
                $locked->update([$column => null]);
            });
            Storage::disk('public')->delete($oldPath);
        }

        return response()->json(['message' => 'فایل حذف شد.']);
    }
}
