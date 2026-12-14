<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Services\ReviewService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(
        protected ReviewService $reviewService
    ) {
    }

    /**
     * GET /api/reviews
     * Returnează recenziile publice vizibile în format JSON
     */
    public function index(): JsonResponse
    {
        $reviews = $this->reviewService->getVisibleReviewsPaginated(10);

        return response()->json([
            'reviews' => ReviewResource::collection($reviews->items())->resolve(),
            'meta' => [
                'current_page' => $reviews->currentPage(),
                'last_page' => $reviews->lastPage(),
                'total' => $reviews->total(),
            ],
        ], 200);
    }

    /**
     * POST /api/listings/{id}/reviews
     * Adaugă o recenzie nouă pentru un anunț activ
     */
    public function store(Request $request, int|string $id): JsonResponse
    {
        $authorId = (int) $request->user()->id;

        $eligibilityError = $this->reviewService->checkReviewEligibility($id, $authorId);
        if ($eligibilityError !== null) {
            return response()->json([
                'message' => $eligibilityError['message'],
            ], $eligibilityError['status']);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $review = $this->reviewService->createReview([
                'listing_id' => (int) $id,
                'rating' => (int) $validated['rating'],
                'comment' => $validated['comment'],
            ], $authorId);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => 'Ai lăsat deja o recenzie pentru acest anunț.'], 422);
        }
        $review->setRelation('author', $request->user());

        return response()->json([
            'message' => 'Recenzia a fost adăugată cu succes!',
            'review' => (new ReviewResource($review))->resolve(),
        ], 201);
    }

    /**
     * PUT /api/reviews/{id}
     * Actualizează recenzia proprie a utilizatorului autentificat
     */
    public function update(Request $request, int|string $id): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'max:1000'],
        ]);

        $review = $this->reviewService->updateReview($id, $validated, $userId);
        if (!$review) {
            return response()->json(['message' => 'Nu ai permisiunea să modifici această recenzie.'], 403);
        }
        $review->setRelation('author', $request->user());

        return response()->json([
            'message' => 'Recenzia a fost actualizată!',
            'review' => (new ReviewResource($review))->resolve(),
        ], 200);
    }

    /**
     * DELETE /api/reviews/{id}
     * Șterge recenzia proprie a utilizatorului autentificat
     */
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $listingId = $this->reviewService->deleteOwnReview($id, $userId);
        if (!$listingId) {
            return response()->json(['message' => 'Nu ai permisiunea să ștergi această recenzie.'], 403);
        }

        return response()->json([
            'message' => 'Recenzia a fost ștearsă.',
            'listing_id' => $listingId,
        ], 200);
    }
}
