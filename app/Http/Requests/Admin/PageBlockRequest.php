<?php

namespace App\Http\Requests\Admin;

use App\Rules\SafeLink;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates one page block, using the field list in config/blocks.php.
 */
class PageBlockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function fields(): array
    {
        return config("blocks.{$this->route('block')}.fields", []);
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach ($this->fields() as $key => $field) {
            match ($field['type']) {
                'toggle' => $merge[$key] = $this->boolean($key),
                'image' => $merge["remove_{$key}"] = $this->boolean("remove_{$key}"),
                'list' => $merge[$key] = array_values(array_filter(array_map(
                    fn (mixed $item): string => trim((string) $item),
                    (array) $this->input($key, []),
                ), fn (string $item): bool => $item !== '')),
                'items' => $merge[$key] = array_values(array_filter(
                    (array) $this->input($key, []),
                    fn (mixed $item): bool => is_array($item) && collect($item)->filter(fn (mixed $value): bool => trim((string) $value) !== '')->isNotEmpty(),
                )),
                default => null,
            };
        }

        $this->merge($merge);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [];

        foreach ($this->fields() as $key => $field) {
            switch ($field['type']) {
                case 'toggle':
                    $rules[$key] = ['boolean'];
                    break;
                case 'image':
                    $rules[$key] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
                    $rules["remove_{$key}"] = ['boolean'];
                    break;
                case 'list':
                    $rules[$key] = ['array', 'max:'.($field['max_items'] ?? 10)];
                    $rules["{$key}.*"] = ['string', 'max:'.($field['max'] ?? 255)];
                    break;
                case 'items':
                    $rules[$key] = ['array', 'max:'.($field['max_items'] ?? 10)];
                    foreach ($field['item'] as $subKey => $subField) {
                        $rules["{$key}.*.{$subKey}"] = $this->textRules($subField);
                    }
                    break;
                default:
                    $rules[$key] = $this->textRules($field);
            }
        }

        return $rules;
    }

    /**
     * Friendly names such as "steps 2 step title" instead of "steps.1.title".
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach ($this->fields() as $key => $field) {
            $attributes[$key] = strtolower($field['label']);

            foreach ($field['item'] ?? [] as $subKey => $subField) {
                $attributes["{$key}.*.{$subKey}"] = strtolower($subField['label']);
            }
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<int, mixed>
     */
    private function textRules(array $field): array
    {
        $rules = [($field['required'] ?? false) ? 'required' : 'nullable', 'string', 'max:'.($field['max'] ?? ($field['type'] === 'link' ? 500 : 255))];

        if ($field['type'] === 'link') {
            $rules[] = new SafeLink;
        }

        return $rules;
    }
}
