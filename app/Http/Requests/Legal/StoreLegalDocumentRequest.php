<?php

namespace App\Http\Requests\Legal;

use App\Enums\Legal\Document;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Adding a document means picking one of the catalogue documents that has
 * not been added yet. The title defaults to the catalogue name.
 */
class StoreLegalDocumentRequest extends LegalDocumentRequest
{
    protected function prepareForValidation(): void
    {
        $document = Document::tryFrom((string) $this->input('slug'));

        if ($document && ! $this->filled('title')) {
            $this->merge(['title' => $document->label()]);
        }

        if ($document && ! $this->has('sort_order')) {
            $this->merge(['sort_order' => $document->position()]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', Rule::in(Document::values()), Rule::unique('legal_documents', 'slug')],
            ...parent::rules(),
        ];
    }

    public function messages(): array
    {
        return [
            'slug.required' => 'Choose which document to add',
            'slug.in' => 'Choose one of the legal documents in the list',
            'slug.unique' => 'This document has already been added. Edit the existing one instead.',
        ];
    }
}
