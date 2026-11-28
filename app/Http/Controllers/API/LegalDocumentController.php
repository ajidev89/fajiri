<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\Legal\LegalDocumentResource;
use App\Models\LegalDocument;

class LegalDocumentController extends Controller
{
    /**
     * Published documents without their content, for footers and link lists.
     */
    public function index()
    {
        $documents = LegalDocument::published()
            ->select(['id', 'title', 'slug', 'is_published', 'sort_order', 'published_at', 'created_at', 'updated_at'])
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        return $this->handleSuccessResponse(
            'Legal documents fetched successfully',
            LegalDocumentResource::collection($documents)->resolve()
        );
    }

    public function show(string $slug)
    {
        $document = LegalDocument::published()->where('slug', $slug)->firstOrFail();

        return $this->handleSuccessResponse(
            'Legal document fetched successfully',
            (new LegalDocumentResource($document))->resolve()
        );
    }
}
