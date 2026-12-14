<?php

namespace App\Services;

use App\Accessors\PromotionPlanAccessor;
use App\Models\PromotionPlan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class PromotionPlanService
{
    public function __construct(
        protected PromotionPlanAccessor $promotionPlanAccessor,
        protected EntityCacheService $entityCache,
        protected EntityLogService $entityLog
    ) {
    }

    public function getPromotionPlans(bool $visibleOnly = true): Collection
    {
        $subKey = $visibleOnly ? 'visible.all' : 'all';

        return $this->entityCache->remember(
            EntityCacheService::ENTITY_PROMOTION_PLANS,
            $subKey,
            fn () => $this->promotionPlanAccessor->getAll(visibleOnly: $visibleOnly)
        );
    }

    public function getPromotionPlanById(int|string $id): ?PromotionPlan
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_PROMOTION_PLANS,
            "id.{$id}",
            fn () => $this->promotionPlanAccessor->getById($id)
        );
    }

    public function getUserActivePlanId(int|string $userId): ?int
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_PROMOTION_PLANS,
            "user_active_plan_id.{$userId}",
            fn () => $this->promotionPlanAccessor->getLatestActivePlanIdForUser($userId)
        );
    }

    public function getUserCurrentPlan(?int $userId): ?PromotionPlan
    {
        if (!$userId) {
            return null;
        }

        return $this->entityCache->remember(
            EntityCacheService::ENTITY_PROMOTION_PLANS,
            "user_current_plan.{$userId}",
            function () use ($userId) {
                $planId = $this->getUserActivePlanId($userId);
                if ($planId) {
                    $plan = $this->promotionPlanAccessor->getByIdIncludingDeleted($planId);
                    if ($plan) {
                        return $plan;
                    }
                }

                return $this->promotionPlanAccessor->getFreePlan();
            }
        );
    }

    public function selectUserPlan(int $userId, int $planId, string $paymentMethod = 'card'): ?PromotionPlan
    {
        $plan = $this->promotionPlanAccessor->getById($planId);
        if (!$plan || $plan->is_hidden || $plan->is_deleted) {
            return null;
        }

        $this->promotionPlanAccessor->setUserPlan($userId, $plan, $paymentMethod);
        $this->invalidatePromotionPlansCache([
            'action' => 'select_user_plan',
            'user_id' => $userId,
            'plan_id' => $plan->id,
        ]);

        Log::info('User selected promotion plan', [
            'user_id' => $userId,
            'plan_id' => $plan->id,
            'plan_name' => $plan->name,
            'payment_method' => $paymentMethod,
        ]);

        $this->entityLog->info(EntityLogService::ENTITY_PROMOTION_PLAN, 'user_selected', $plan->id, [
            'plan_name' => $plan->name,
            'payment_method' => $paymentMethod,
        ], $userId);

        return $plan;
    }

    public function getUserPromotionsHistory(int|string $userId): Collection
    {
        return $this->promotionPlanAccessor->getUserPromotionsHistory($userId);
    }

    public function createPromotionPlan(array $data): PromotionPlan
    {
        $plan = $this->promotionPlanAccessor->create($data);
        $this->invalidatePromotionPlansCache();

        Log::info('Promotion plan created', [
            'plan_id' => $plan->id,
            'name' => $plan->name,
            'price' => $plan->price,
        ]);
        $this->entityLog->info(EntityLogService::ENTITY_PROMOTION_PLAN, 'created', $plan->id, [
            'name' => $plan->name,
            'price' => $plan->price,
            'durationDays' => $plan->durationDays,
            'maxItems' => $plan->maxItems,
        ]);

        return $plan;
    }

    public function updatePromotionPlan(int|string $id, array $data): bool
    {
        $updated = $this->promotionPlanAccessor->update($id, $data);

        if ($updated) {
            $this->invalidatePromotionPlansCache();

            Log::info('Promotion plan updated', [
                'plan_id' => $id,
                'updated_fields' => array_keys($data),
            ]);
            $this->entityLog->info(EntityLogService::ENTITY_PROMOTION_PLAN, 'updated', $id, [
                'updated_fields' => array_keys($data),
            ]);
        }

        return $updated;
    }

    public function togglePromotionPlanVisibility(int|string $id): ?PromotionPlan
    {
        $plan = $this->promotionPlanAccessor->toggleHidden($id);

        if ($plan) {
            $this->invalidatePromotionPlansCache();

            Log::info('Promotion plan visibility toggled', [
                'plan_id' => $id,
                'is_hidden' => $plan->is_hidden,
            ]);
            $this->entityLog->info(EntityLogService::ENTITY_PROMOTION_PLAN, 'visibility_toggled', $id, [
                'is_hidden' => (bool) $plan->is_hidden,
            ]);
        }

        return $plan;
    }

    public function deletePromotionPlan(int|string $id): bool
    {
        $deleted = $this->promotionPlanAccessor->delete($id);

        if ($deleted) {
            $this->invalidatePromotionPlansCache();

            Log::info('Promotion plan soft deleted', [
                'plan_id' => $id,
            ]);
            $this->entityLog->info(EntityLogService::ENTITY_PROMOTION_PLAN, 'soft_deleted', $id);
        }

        return $deleted;
    }

    public function invalidatePromotionPlansCache(array $context = []): void
    {
        $this->entityCache->invalidate(EntityCacheService::ENTITY_PROMOTION_PLANS, $context);
    }
}
