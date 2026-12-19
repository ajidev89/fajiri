<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Faq\FaqRequest;
use App\Http\Requests\Faq\FaqTypeRequest;
use App\Http\Resources\Faq\FaqResource;
use App\Models\Faq;
use App\Models\FaqType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminFaqController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'type' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Faq::query()->with('faqType');

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        if ($request->filled('search')) {
            $term = $request->input('search');
            $query->where(function ($builder) use ($term) {
                $builder->where('question', 'like', "%{$term}%")
                    ->orWhere('answer', 'like', "%{$term}%");
            });
        }

        $sortBy = in_array($request->input('sort_by'), ['created_at', 'updated_at', 'question', 'type', 'sort_order'], true)
            ? $request->input('sort_by')
            : 'sort_order';
        $sortOrder = in_array(strtolower((string) $request->input('sort_order', 'asc')), ['asc', 'desc'], true)
            ? strtolower((string) $request->input('sort_order', 'asc'))
            : 'asc';

        $faqs = $query->orderBy($sortBy, $sortOrder)
            ->orderBy('created_at')
            ->paginate($request->integer('per_page', 15));

        return $this->handleSuccessCollectionResponse(
            'FAQs fetched successfully',
            FaqResource::collection($faqs)
        );
    }

    /**
     * Every FAQ type with how many FAQs use it, for managing types.
     */
    public function types()
    {
        $types = FaqType::ordered()->withCount('faqs')->get()->map(fn (FaqType $type) => $this->typePayload($type));

        return $this->handleSuccessResponse('FAQ types fetched successfully', $types->values());
    }

    /**
     * Add a FAQ type. It goes to the end of the list.
     */
    public function storeType(FaqTypeRequest $request)
    {
        $type = FaqType::create([
            'label' => $request->validated('label'),
            'value' => FaqType::uniqueValue($request->validated('slug')),
            'sort_order' => (int) FaqType::max('sort_order') + 1,
        ]);

        return $this->handleSuccessResponse('FAQ type created successfully', $this->typePayload($type));
    }

    /**
     * Rename a type. Only the label changes: the value stays, so its FAQs
     * and any links filtering by it keep working.
     */
    public function updateType(Request $request, FaqType $faqType)
    {
        $request->merge(['label' => trim((string) $request->input('label'))]);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:100', Rule::unique('faq_types', 'label')->ignore($faqType->id)],
        ], [
            'label.unique' => 'A type with this name already exists.',
        ]);

        $faqType->update($data);

        return $this->handleSuccessResponse('FAQ type renamed successfully', $this->typePayload($faqType->loadCount('faqs')));
    }

    /**
     * Delete a type. If FAQs use it, move_to (another type's value) says
     * where they go; without it the delete is refused. The last type stays.
     */
    public function destroyType(Request $request, FaqType $faqType)
    {
        $data = $request->validate([
            'move_to' => [
                'nullable',
                'string',
                Rule::exists('faq_types', 'value'),
                Rule::notIn([$faqType->value]),
            ],
        ], [
            'move_to.exists' => 'Choose an existing type to move the questions to.',
            'move_to.not_in' => 'Choose a different type to move the questions to.',
        ]);

        if (FaqType::count() <= 1) {
            throw ValidationException::withMessages([
                'type' => 'Keep at least one FAQ type.',
            ]);
        }

        $inUse = $faqType->faqs()->count();

        if ($inUse > 0 && empty($data['move_to'])) {
            throw ValidationException::withMessages([
                'move_to' => "{$inUse} question(s) use this type. Choose a type to move them to.",
            ]);
        }

        DB::transaction(function () use ($faqType, $data, $inUse) {
            if ($inUse > 0) {
                $faqType->faqs()->update(['type' => $data['move_to']]);
            }

            $faqType->delete();
        });

        return $this->handleSuccessResponse('FAQ type deleted successfully', [
            'moved' => $inUse,
            'moved_to' => $inUse > 0 ? $data['move_to'] : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function typePayload(FaqType $type): array
    {
        return [
            'id' => $type->id,
            'value' => $type->value,
            'label' => $type->label,
            'sort_order' => $type->sort_order,
            'faqs_count' => (int) ($type->faqs_count ?? 0),
        ];
    }

    public function store(FaqRequest $request)
    {
        $faq = Faq::create($request->validated())->load('faqType');

        return $this->handleSuccessResponse(
            'FAQ created successfully',
            new FaqResource($faq)
        );
    }

    public function update(FaqRequest $request, Faq $faq)
    {
        $faq->update($request->validated());
        $faq->load('faqType');

        return $this->handleSuccessResponse(
            'FAQ updated successfully',
            new FaqResource($faq)
        );
    }

    public function destroy(Faq $faq)
    {
        $faq->delete();

        return $this->handleSuccessResponse('FAQ deleted successfully');
    }
}
