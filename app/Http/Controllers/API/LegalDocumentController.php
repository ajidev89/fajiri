<?php

namespace App\Http\Controllers\API;

use App\Enums\Legal\Type;
use App\Http\Controllers\Controller;
use App\Http\Resources\Legal\LegalDocumentResource;
use App\Models\LegalDocument;

class LegalDocumentController extends Controller
{
    /**
     * Every published legal document, in the order the types are declared
     * (terms, then privacy). Types the admin has not written yet are left out.
     */
    public function index()
    {
        $order = array_map(fn (Type $type) => $type->value, Type::cases());

        $documents = LegalDocument::all()
            ->sortBy(fn (LegalDocument $document) => array_search($document->type->value, $order, true))
            ->values();

        return $this->handleSuccessResponse(
            'Legal documents fetched successfully',
            LegalDocumentResource::collection($documents)->resolve()
        );
    }

    public function show(Type $type)
    {
        $document = LegalDocument::where('type', $type)->firstOrFail();

        return $this->handleSuccessResponse(
            'Legal document fetched successfully',
            (new LegalDocumentResource($document))->resolve()
        );
    }
}
