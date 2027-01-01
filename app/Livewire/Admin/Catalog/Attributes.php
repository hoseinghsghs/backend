<?php

namespace App\Livewire\Admin\Catalog;

use App\Models\Attribute as ProductAttribute;
use App\Models\AttributeValue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Attributes extends Component
{
    public ?int $editingAttributeId = null;
    public string $name = '';
    public string $slug = '';
    public string $displayType = 'text';
    public bool $isFilterable = true;
    public int $sortOrder = 0;
    public array $values = [];

    public function updatedName(): void
    {
        if ($this->slug === '') {
            $this->slug = Str::slug($this->name);
        }
    }

    public function edit(?int $id = null): void
    {
        $this->resetValidation();
        $this->editingAttributeId = $id;

        if (! $id) {
            $this->resetForm();
            return;
        }

        $attribute = ProductAttribute::query()->with('values')->findOrFail($id);
        $this->name = $attribute->name;
        $this->slug = $attribute->slug;
        $this->displayType = $attribute->display_type;
        $this->isFilterable = (bool) $attribute->is_filterable;
        $this->sortOrder = (int) $attribute->sort_order;
        $this->values = $attribute->values->map(fn (AttributeValue $value) => [
            'id' => $value->id,
            'value' => $value->value,
            'slug' => $value->slug,
            'color_code' => $value->color_code ?? '',
            'sort_order' => $value->sort_order,
        ])->all();
    }

    public function addValue(): void
    {
        $this->values[] = [
            'id' => null,
            'value' => '',
            'slug' => '',
            'color_code' => '',
            'sort_order' => count($this->values),
        ];
    }

    public function removeValue(int $index): void
    {
        $valueData = $this->values[$index] ?? null;
        if (! $valueData) {
            return;
        }

        if (! empty($valueData['id'])) {
            $value = AttributeValue::query()->findOrFail($valueData['id']);
            if ($value->variants()->exists()) {
                throw ValidationException::withMessages([
                    "values.$index.value" => 'این مقدار به تنوع محصول متصل است و قابل حذف نیست.',
                ]);
            }
            $value->delete();
        }

        unset($this->values[$index]);
        $this->values = array_values($this->values);
    }

    public function save(): void
    {
        foreach ($this->values as $index => $value) {
            $slug = trim((string) ($value['slug'] ?? ''));
            if ($slug === '') {
                $slug = Str::slug((string) ($value['value'] ?? ''));
            }
            if ($slug === '') {
                $slug = 'value-'.($index + 1);
            }
            $this->values[$index]['slug'] = $slug;
        }

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('attributes', 'slug')->ignore($this->editingAttributeId)],
            'displayType' => ['required', 'in:text,color,button'],
            'isFilterable' => ['boolean'],
            'sortOrder' => ['required', 'integer', 'min:0', 'max:65535'],
            'values' => ['array'],
        ];

        foreach ($this->values as $index => $value) {
            $rules["values.$index.value"] = ['required', 'string', 'max:120'];
            $rules["values.$index.slug"] = [
                'required', 'string', 'max:140', 'distinct',
                Rule::unique('attribute_values', 'slug')
                    ->where('attribute_id', $this->editingAttributeId)
                    ->ignore($value['id'] ?? null),
            ];
            $rules["values.$index.color_code"] = ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'];
            $rules["values.$index.sort_order"] = ['nullable', 'integer', 'min:0', 'max:65535'];
        }

        $this->validate($rules);

        DB::transaction(function () {
            $attribute = $this->editingAttributeId
                ? ProductAttribute::query()->lockForUpdate()->findOrFail($this->editingAttributeId)
                : new ProductAttribute();

            $attribute->fill([
                'name' => trim($this->name),
                'slug' => trim($this->slug),
                'display_type' => $this->displayType,
                'is_filterable' => $this->isFilterable,
                'sort_order' => $this->sortOrder,
            ]);
            $attribute->save();

            foreach ($this->values as $valueData) {
                $data = [
                    'value' => trim($valueData['value']),
                    'slug' => trim($valueData['slug']),
                    'color_code' => trim((string) ($valueData['color_code'] ?? '')) ?: null,
                    'sort_order' => (int) ($valueData['sort_order'] ?? 0),
                ];

                if (! empty($valueData['id'])) {
                    $attribute->values()->whereKey($valueData['id'])->firstOrFail()->update($data);
                } else {
                    $attribute->values()->create($data);
                }
            }

            $this->editingAttributeId = $attribute->id;
        });

        session()->flash('attribute_success', 'ویژگی و مقادیر آن ذخیره شد.');
        $this->edit($this->editingAttributeId);
    }

    public function delete(int $id): void
    {
        $attribute = ProductAttribute::query()->with('values')->findOrFail($id);
        foreach ($attribute->values as $value) {
            if ($value->variants()->exists()) {
                throw ValidationException::withMessages([
                    'attributeDelete' => 'این ویژگی در تنوع محصولات استفاده شده است و قابل حذف نیست.',
                ]);
            }
        }

        DB::transaction(function () use ($attribute) {
            $attribute->values()->delete();
            $attribute->delete();
        });

        if ($this->editingAttributeId === $id) {
            $this->resetForm();
        }
        session()->flash('attribute_success', 'ویژگی حذف شد.');
    }

    private function resetForm(): void
    {
        $this->reset(['editingAttributeId', 'name', 'slug', 'values']);
        $this->displayType = 'text';
        $this->isFilterable = true;
        $this->sortOrder = 0;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.catalog.attributes', [
            'attributes' => ProductAttribute::query()->withCount('values')
                ->with(['values' => fn ($query) => $query->orderBy('sort_order')])
                ->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }
}
