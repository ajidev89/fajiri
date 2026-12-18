<?php

namespace App\Http\Requests\Legal;

use App\Enums\Legal\Document;
use App\Models\LegalDocument;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Admins add as many legal documents as they need. The slug (the public URL,
 * /legal/{slug}) is optional: left out, it is made from the title and
 * numbered when taken. A catalogue slug with no title gets the catalogue name.
 */
class StoreLegalDocumentRequest extends LegalDocumentRequest
{
    protected function prepareForValidation(): void
    {
        $slug = Str::slug((string) $this->input('slug'));
        $document = Document::tryFrom($slug);

        if ($document && ! $this->filled('title')) {
            $this->merge(['title' => $document->label()]);
        }

        $this->merge(['slug' => $slug !== '' ? $slug : null]);

        if (! $this->has('sort_order')) {
            $this->merge([
                'sort_order' => $document
                    ? $document->position()
                    : (int) LegalDocument::max('sort_order') + 1,
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('legal_documents', 'slug')],
            ...parent::rules(),
        ];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => 'Another document already uses this link. Choose a different one.',
        ];
    }
}
