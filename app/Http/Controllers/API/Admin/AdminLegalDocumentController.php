<?php

namespace App\Http\Controllers\API\Admin;

use App\Enums\Legal\Document;
use App\Http\Controllers\Controller;
use App\Http\Requests\Legal\LegalDocumentRequest;
use App\Http\Requests\Legal\StoreLegalDocumentRequest;
use App\Http\Resources\Legal\LegalDocumentResource;
use App\Models\LegalDocument;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminLegalDocumentController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', 'in:published,draft'],
        ]);

        $query = LegalDocument::query()
            ->select(['id', 'title', 'slug', 'is_published', 'sort_order', 'published_at', 'created_at', 'updated_at']);

        if ($request->filled('status')) {
            $query->where('is_published', $request->input('status') === 'published');
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%'.$request->input('search').'%');
        }

        $sortBy = in_array($request->input('sort_by'), ['title', 'sort_order', 'created_at', 'updated_at'], true)
            ? $request->input('sort_by')
            : 'sort_order';
        $sortOrder = in_array(strtolower((string) $request->input('sort_order', 'asc')), ['asc', 'desc'], true)
            ? strtolower((string) $request->input('sort_order', 'asc'))
            : 'asc';

        $documents = $query->orderBy($sortBy, $sortOrder)
            ->orderBy('title')
            ->paginate($request->integer('per_page', 15));

        return $this->handleSuccessCollectionResponse(
            'Legal documents fetched successfully',
            LegalDocumentResource::collection($documents)
        );
    }

    public function show(LegalDocument $legalDocument)
    {
        return $this->handleSuccessResponse(
            'Legal document fetched successfully',
            new LegalDocumentResource($legalDocument)
        );
    }

    public function pdf(LegalDocument $legalDocument)
    {
        $filename = ($legalDocument->slug ?: Str::slug($legalDocument->title) ?: 'legal-document').'.pdf';

        return Pdf::loadView('pdf.legal-document', ['document' => $legalDocument])
            ->setPaper('a4')
            ->download($filename);
    }

    /**
     * The standard documents, with the id of the saved copy (null when it has
     * not been added), as suggestions. Admins can add other documents too.
     */
    public function catalogue()
    {
        $saved = LegalDocument::query()
            ->whereIn('slug', Document::values())
            ->pluck('id', 'slug');

        $data = collect(Document::cases())->map(fn (Document $document) => [
            'slug' => $document->value,
            'title' => $document->label(),
            'document_id' => $saved->get($document->value),
        ])->values();

        return $this->handleSuccessResponse('Legal document catalogue fetched successfully', $data);
    }

    public function store(StoreLegalDocumentRequest $request)
    {
        try {
            $document = LegalDocument::create($request->validated());
        } catch (UniqueConstraintViolationException) {
            // Two admins took the same link at the same moment.
            throw ValidationException::withMessages([
                'slug' => 'Another document already uses this link. Choose a different one.',
            ]);
        }

        return $this->handleSuccessResponse(
            'Legal document created successfully',
            new LegalDocumentResource($document)
        );
    }

    public function update(LegalDocumentRequest $request, LegalDocument $legalDocument)
    {
        $legalDocument->update($request->validated());

        return $this->handleSuccessResponse(
            'Legal document updated successfully',
            new LegalDocumentResource($legalDocument)
        );
    }

    public function destroy(LegalDocument $legalDocument)
    {
        $legalDocument->delete();

        return $this->handleSuccessResponse('Legal document deleted successfully');
    }
}
