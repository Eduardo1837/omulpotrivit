<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PromotionPlanService;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function __construct(
        protected PromotionPlanService $promotionPlanService
    ) {
    }

    public function index()
    {
        $plans = $this->promotionPlanService->getPromotionPlans(visibleOnly: false);

        return view('admin.plans.index', compact('plans'));
    }

    public function create()
    {
        return view('admin.plans.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|string|max:10',
            'durationDays' => 'required|integer|min:0',
            'maxItems' => 'nullable|integer|min:1',
        ]);

        $this->promotionPlanService->createPromotionPlan($validated);

        return redirect()->route('admin.plans.index')->with('success', 'Planul de promovare a fost creat cu succes.');
    }

    public function edit(int|string $id)
    {
        $plan = $this->promotionPlanService->getPromotionPlanById($id);
        if (!$plan) {
            abort(404);
        }

        return view('admin.plans.edit', compact('plan'));
    }

    public function update(Request $request, int|string $id)
    {
        $plan = $this->promotionPlanService->getPromotionPlanById($id);
        if (!$plan) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|string|max:10',
            'durationDays' => 'required|integer|min:0',
            'maxItems' => 'nullable|integer|min:1',
        ]);

        $this->promotionPlanService->updatePromotionPlan($id, $validated);

        return redirect()->route('admin.plans.index')->with('success', 'Planul de promovare a fost actualizat cu succes.');
    }

    public function toggleVisibility(int|string $id)
    {
        $plan = $this->promotionPlanService->togglePromotionPlanVisibility($id);
        if (!$plan) {
            abort(404);
        }

        $statusLabel = $plan->is_hidden ? 'ascuns' : 'vizibil';

        return redirect()->route('admin.plans.index')->with('success', "Planul \"{$plan->name}\" este acum {$statusLabel}.");
    }

    public function destroy(int|string $id)
    {
        $plan = $this->promotionPlanService->getPromotionPlanById($id);
        if (!$plan) {
            abort(404);
        }

        if (!$this->promotionPlanService->deletePromotionPlan($id)) {
            return redirect()->route('admin.plans.index')
                ->with('error', 'Planul de promovare nu a putut fi șters.');
        }

        return redirect()->route('admin.plans.index')->with('success', 'Planul de promovare a fost șters cu succes.');
    }
}
