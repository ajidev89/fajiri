<?php

namespace App\Http\Requests\Faq;

use App\Http\Requests\ApiRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * A new FAQ type needs only a name; its value is made from the name
 * (numbered when that value is taken by a renamed type).
 */
class FaqTypeRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        $label = trim((string) $this->input('label'));

        $this->merge([
            'label' => $label,
            'slug' => Str::slug($label),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:100', Rule::unique('faq_types', 'label')],
            'slug' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'label.unique' => 'A type with this name already exists.',
            'slug.required' => 'Enter a type name with at least one letter or number.',
        ];
    }
}
