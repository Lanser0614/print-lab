<?php

namespace App\Http\Requests;

use App\Models\ProductVariant;
use Illuminate\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SaveDesignDraftRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer'],
            'title' => ['nullable', 'string', 'max:120'],
            'sides' => ['required', 'array'],
            'sides.front' => ['nullable', 'array'],
            'sides.back' => ['nullable', 'array'],
            'sides.*.canvasSize' => ['nullable', 'numeric', 'min:1', 'max:4000'],
            'sides.*.layers' => ['nullable', 'array', 'max:40'],
            'preview_image' => ['nullable', 'string'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (array_diff(array_keys((array) $this->input('sides')), ['front', 'back']) !== []) {
                    $validator->errors()->add('sides', 'Only front and back sides are supported.');
                }

                $layerCount = collect(['front', 'back'])
                    ->sum(fn (string $side): int => count((array) $this->input("sides.$side.layers", [])));
                if ($layerCount === 0) {
                    $validator->errors()->add('sides', __('site.drafts_empty'));
                }

                if ($this->filled('variant_id')) {
                    $variant = ProductVariant::query()->find($this->integer('variant_id'));
                    if (! $variant || $variant->product_id !== $this->integer('product_id')) {
                        $validator->errors()->add('variant_id', 'The selected variant does not belong to the product.');
                    }
                }
            },
        ];
    }

    /**
     * @return array{product_id: int, variant_id: ?int, title: ?string, sides: array<string, mixed>, preview_image: ?string}
     */
    public function draftData(): array
    {
        return [
            'product_id' => $this->integer('product_id'),
            'variant_id' => $this->filled('variant_id') ? $this->integer('variant_id') : null,
            'title' => $this->filled('title') ? trim((string) $this->input('title')) : null,
            'sides' => (array) $this->input('sides'),
            'preview_image' => $this->input('preview_image'),
        ];
    }
}
