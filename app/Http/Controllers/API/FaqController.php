<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\Faq\FaqResource;
use App\Models\Faq;
use App\Models\FaqType;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    public function types()
    {
        $types = FaqType::ordered()->get()->map(fn (FaqType $type) => [
            'value' => $type->value,
            'label' => $type->label,
        ])->values();

        return $this->handleSuccessResponse('FAQ types fetched successfully', $types);
    }

    public function index(Request $request)
    {
        $request->validate([
            'type' => ['nullable', 'string', 'max:100'],
        ]);

        $faqs = Faq::query()
            ->with('faqType')
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->string('type')))
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get();

        return $this->handleSuccessResponse(
            'FAQs fetched successfully',
            FaqResource::collection($faqs)->resolve()
        );
    }
}
