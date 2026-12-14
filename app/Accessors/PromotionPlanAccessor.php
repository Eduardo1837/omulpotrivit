<?php

namespace App\Accessors;

use App\Models\Payment;
use App\Models\Promotion;
use App\Models\PromotionPlan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PromotionPlanAccessor
{
    /**
     * Returnează planurile de promovare neșterse ordonate după preț.
     */
    public function getAll(bool $visibleOnly = true): Collection
    {
        $query = PromotionPlan::where('is_deleted', false);

        if ($visibleOnly) {
            $query->where('is_hidden', false);
        }

        return $query->orderBy('price')->get();
    }

    /**
     * Găsește un plan de promovare după ID (excluzând cele șterse logic).
     */
    public function getById(int|string $id): ?PromotionPlan
    {
        return PromotionPlan::where('is_deleted', false)->find($id);
    }

    /**
     * Găsește un plan de promovare după ID, inclusiv dacă a fost șters logic (pentru abonamente active existente).
     */
    public function getByIdIncludingDeleted(int|string $id): ?PromotionPlan
    {
        return PromotionPlan::find($id);
    }

    /**
     * Creează un plan de promovare nou.
     */
    public function create(array $data): PromotionPlan
    {
        return PromotionPlan::create($data);
    }

    /**
     * Actualizează un plan de promovare existent (excluzând cele șterse logic).
     */
    public function update(int|string $id, array $data): bool
    {
        $plan = PromotionPlan::where('is_deleted', false)->find($id);
        return $plan ? $plan->update($data) : false;
    }

    /**
     * Șterge logic un plan de promovare după ID (is_deleted = true).
     */
    public function delete(int|string $id): bool
    {
        $plan = PromotionPlan::where('is_deleted', false)->find($id);
        return $plan ? $plan->update(['is_deleted' => true]) : false;
    }

    /**
     * Comută vizibilitatea (is_hidden) a unui plan de promovare (excluzând cele șterse logic).
     */
    public function toggleHidden(int|string $id): ?PromotionPlan
    {
        $plan = PromotionPlan::where('is_deleted', false)->find($id);
        if (!$plan) {
            return null;
        }

        $plan->update(['is_hidden' => !$plan->is_hidden]);

        return $plan->fresh();
    }

    /**
     * Înregistrează o promovare activă pentru utilizator și anunț, închizând promovările anterioare
     * și salvând tranzacția în payments pentru planurile plătite.
     */
    public function recordUserPromotion(int $userId, int|string $listingId, PromotionPlan $plan): Promotion
    {
        return $this->activatePromotion($userId, $plan, $listingId, 'card');
    }

    /**
     * Returnează planul gratuit implicit (primul plan vizibil cu preț 0).
     */
    public function getFreePlan(): ?PromotionPlan
    {
        return PromotionPlan::where('is_deleted', false)
            ->where('is_hidden', false)
            ->where('price', '<=', 0)
            ->orderBy('id')
            ->first();
    }

    /**
     * Setează planul activ la nivel de utilizator (fără a fi legat de un anunț specific).
     */
    public function setUserPlan(int $userId, PromotionPlan $plan, string $paymentMethod = 'card'): Promotion
    {
        return $this->activatePromotion($userId, $plan, null, $paymentMethod);
    }

    /**
     * Helper tranzacțional comun pentru activarea unei promovări și înregistrarea plății.
     */
    protected function activatePromotion(int $userId, PromotionPlan $plan, int|string|null $listingId, string $paymentMethod): Promotion
    {
        return DB::transaction(function () use ($userId, $plan, $listingId, $paymentMethod) {
            $now = now();

            $expireQuery = Promotion::where('status', 'ACTIVE');
            if ($listingId !== null) {
                $expireQuery->where('listing_id', $listingId);
            } else {
                $expireQuery->where('user_id', $userId)->whereNull('listing_id');
            }

            $expireQuery->update([
                'status' => 'REPLACED',
                'endsAt' => $now,
            ]);

            $promotion = Promotion::create([
                'plan_id' => $plan->id,
                'user_id' => $userId,
                'listing_id' => $listingId,
                'startsAt' => $now,
                'endsAt' => $plan->durationDays > 0 ? $now->copy()->addDays((int) $plan->durationDays) : null,
                'status' => 'ACTIVE',
            ]);

            if ((float) $plan->price > 0) {
                Payment::create([
                    'user_id' => $userId,
                    'promotion_id' => $promotion->id,
                    'amount' => $plan->price,
                    'currency' => $plan->currency ?? 'RON',
                    'method' => $paymentMethod,
                    'status' => 'COMPLETED',
                    'paidAt' => $now,
                ]);
            }

            return $promotion;
        });
    }

    /**
     * Returnează ID-ul ultimului plan activ selectat/folosit de utilizator (neexpirat).
     * Prioritizăm abonamentul la nivel de utilizator (listing_id = null) dacă există.
     */
    public function getLatestActivePlanIdForUser(int|string $userId): ?int
    {
        $notExpired = fn ($q) => $q->whereNull('endsAt')->orWhere('endsAt', '>', now());

        $userPlan = Promotion::where('user_id', $userId)
            ->whereNull('listing_id')
            ->where('status', 'ACTIVE')
            ->where($notExpired)
            ->latest('id')
            ->first();

        if ($userPlan) {
            return $userPlan->plan_id;
        }

        $promotion = Promotion::where('user_id', $userId)
            ->where('status', 'ACTIVE')
            ->where($notExpired)
            ->whereHas('listing', fn ($q) => $q->where('status', '!=', 'deleted'))
            ->latest('id')
            ->first();

        return $promotion?->plan_id;
    }

    /**
     * Returnează istoricul complet al promovărilor/abonamentelor unui utilizator.
     */
    public function getUserPromotionsHistory(int|string $userId): Collection
    {
        return Promotion::with(['plan', 'listing', 'payments'])
            ->where('user_id', $userId)
            ->latest('id')
            ->get();
    }
}
