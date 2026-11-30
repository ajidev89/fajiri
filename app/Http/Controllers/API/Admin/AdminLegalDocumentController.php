<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Legal\LegalDocumentRequest;
use App\Http\Resources\Legal\LegalDocumentResource;
use App\Models\LegalDocument;
use Illuminate\Http\Request;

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

    public function store(LegalDocumentRequest $request)
    {
        $document = LegalDocument::create($request->validated());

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
