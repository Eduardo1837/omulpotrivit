<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PromotionPlanResource;
use App\Services\ListingService;
use App\Services\PromotionPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function __construct(
        protected PromotionPlanService $promotionPlanService,
        protected ListingService $listingService
    ) {
    }

    /**
     * GET /api/plans
     * Returnează planurile de promovare disponibile în format JSON
     */
    public function index(): JsonResponse
    {
        $plans = $this->promotionPlanService->getPromotionPlans();

        return response()->json(PromotionPlanResource::collection($plans)->resolve(), 200);
    }

    /**
     * POST /api/plans/select
     * Selectează/activează un plan de promovare pentru utilizatorul autentificat
     */
    public function select(Request $request): JsonResponse
    {
        if ($request->user()?->role === 'admin') {
            return response()->json(['message' => 'Administratorii nu pot selecta planuri de promovare.'], 403);
        }

        $userId = (int) $request->user()->id;

        $validated = $request->validate([
            'plan_id' => 'required|integer|exists:promotion_plans,id',
            'payment_method' => 'nullable|string|in:card,google_play',
        ]);

        $paymentMethod = $validated['payment_method'] ?? 'card';
        $plan = $this->promotionPlanService->selectUserPlan($userId, (int) $validated['plan_id'], $paymentMethod);
        if (!$plan) {
            return response()->json(['message' => 'Planul selectat nu este disponibil.'], 404);
        }

        $quotas = $this->listingService->getUserQuotas($userId);
        if (!empty($quotas['current_plan'])) {
            $quotas['current_plan'] = (new PromotionPlanResource($quotas['current_plan']))->resolve();
        }

        return response()->json([
            'message' => "Planul „{$plan->name}” a fost activat pentru contul tău.",
            'plan' => (new PromotionPlanResource($plan))->resolve(),
            'quotas' => $quotas,
        ], 200);
    }
}
