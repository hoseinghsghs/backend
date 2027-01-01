<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attribute as ProductAttribute;
use App\Models\AttributeValue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminAttributeController extends Controller
{
    public function index(): JsonResponse
    {
        $attributes = ProductAttribute::query()
            ->with(['values' => fn ($query) => $query->orderBy('sort_order')->orderBy('value')])
            ->orderBy('sort_order')->orderBy('name')->get();

        return response()->json(['data' => $attributes->map(fn (ProductAttribute $attribute) => [
            'id' => $attribute->id,
            'name' => $attribute->name,
            'slug' => $attribute->slug,
            'display_type' => $attribute->display_type,
            'is_filterable' => $attribute->is_filterable,
            'sort_order' => $attribute->sort_order,
            'values' => $attribute->values->map(fn (AttributeValue $value) => [
                'id' => $value->id,
                'value' => $value->value,
                'slug' => $value->slug,
                'color_code' => $value->color_code,
                'sort_order' => $value->sort_order,
            ])->values(),
        ])->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedData($request);
        $attribute = DB::transaction(function () use ($data) {
            $attribute = ProductAttribute::create(collect($data)->except('values')->all());
            foreach ($data['values'] ?? [] as $valueData) {
                $attribute->values()->create($valueData);
            }
            return $attribute->load('values');
        });

        return response()->json(['data' => $attribute], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $attribute = ProductAttribute::query()->findOrFail($id);
        $data = $this->validatedData($request, $attribute);
        DB::transaction(function () use ($attribute, $data) {
            $attribute->update(collect($data)->except('values')->all());
            foreach ($data['values'] ?? [] as $valueData) {
                if (! empty($valueData['id'])) {
                    $value = $attribute->values()->find($valueData['id']);
                    if (! $value) {
                        throw ValidationException::withMessages([
                            'values' => 'مقدار ویژگی انتخاب‌شده متعلق به این ویژگی نیست.',
                        ]);
                    }
                    $value->update(collect($valueData)->except('id')->all());
                } else {
                    $attribute->values()->create(collect($valueData)->except('id')->all());
                }
            }
        });

        return response()->json(['data' => $attribute->fresh('values')]);
    }

    private function validatedData(Request $request, ?ProductAttribute $attribute = null): array
    {
        $data = $request->all();
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('attributes', 'slug')->ignore($attribute?->id)],
            'display_type' => ['required', 'in:text,color,button'],
            'is_filterable' => ['required', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'values' => ['sometimes', 'array'],
            'values.*.id' => ['nullable', 'integer'],
            'values.*.value' => ['required', 'string', 'max:120'],
            'values.*.slug' => ['required', 'string', 'max:140', 'distinct'],
            'values.*.color_code' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'values.*.sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ];

        foreach (($data['values'] ?? []) as $index => $valueData) {
            $rules["values.$index.slug"][] = Rule::unique('attribute_values', 'slug')
                ->where('attribute_id', $attribute?->id)
                ->ignore($valueData['id'] ?? null);
        }

        $validated = $request->validate($rules);
        if ($attribute) {
            foreach ($validated['values'] ?? [] as $index => $valueData) {
                if (! empty($valueData['id']) &&
                    ! $attribute->values()->whereKey($valueData['id'])->exists()) {
                    throw ValidationException::withMessages([
                        "values.$index.id" => 'این مقدار متعلق به ویژگی انتخاب‌شده نیست.',
                    ]);
                }
            }
        }

        return $validated;
    }
}
