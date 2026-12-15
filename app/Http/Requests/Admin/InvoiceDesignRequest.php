<?php

namespace App\Http\Requests\Admin;

use App\Content\InvoiceDesign;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Only known shapes, sizes, fonts and colours are kept; words are plain text. */
class InvoiceDesignRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $color = ['sometimes', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $place = ['required', 'integer', 'between:-200,1400'];
        $length = ['sometimes', 'integer', 'between:1,1400'];
        $label = ['sometimes', 'nullable', 'string', 'max:100'];

        return [
            'as_default' => ['sometimes', 'boolean'],
            'style' => ['sometimes', Rule::in(InvoiceDesign::STYLES)],
            'elements' => ['present', 'array', 'max:150'],
            'elements.*.type' => ['required', Rule::in(InvoiceDesign::TYPES)],
            'elements.*.x' => $place,
            'elements.*.y' => $place,
            'elements.*.w' => ['required', 'integer', 'between:1,1400'],
            'elements.*.h' => $length,
            'elements.*.text' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'elements.*.font' => ['sometimes', Rule::in(InvoiceDesign::FONTS)],
            'elements.*.size' => ['sometimes', 'integer', 'between:6,120'],
            'elements.*.radius' => ['sometimes', 'integer', 'between:0,100'],
            'elements.*.color' => $color,
            'elements.*.background' => $color,
            'elements.*.bold' => ['sometimes', 'boolean'],
            'elements.*.italic' => ['sometimes', 'boolean'],
            'elements.*.hidden' => ['sometimes', 'boolean'],
            // The invoice figure shown beside the words.
            'elements.*.value' => ['sometimes', 'nullable', Rule::in(InvoiceDesign::VALUES)],
            'elements.*.align' => ['sometimes', Rule::in(InvoiceDesign::ALIGNMENTS)],
            'elements.*.title' => $label,
            'elements.*.date_label' => $label,
            'elements.*.method_label' => $label,
            'elements.*.amount_label' => $label,
        ];
    }

    /**
     * Exactly the listed properties, with empty text kept as empty text.
     *
     * @return array{style: string, elements: list<array<string, mixed>>}
     */
    public function design(): array
    {
        $allowed = array_flip(['type', 'x', 'y', 'w', 'h', 'text', 'font', 'size', 'radius', 'color', 'background', 'bold', 'italic', 'hidden', 'value', 'align', 'title', 'date_label', 'method_label', 'amount_label']);

        return ['style' => (string) $this->validated('style', 'colorful'), 'elements' => array_values(array_map(
            fn (array $element): array => array_map(fn (mixed $value): mixed => $value ?? '', array_intersect_key($element, $allowed)),
            (array) $this->validated('elements', []),
        ))];
    }
}
