<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\Request;

class PlatformPlanController extends Controller
{
    public function index()
    {
        $plans = Plan::query()->orderBy('display_order')->orderBy('id')->get();

        return view('platform.plans.index', compact('plans'));
    }

    public function create()
    {
        return view('platform.plans.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'seat_limit' => 'required|integer|min:1',
            'storage_limit_gb' => 'required|integer|min:1',
            'trial_days' => 'required|integer|min:0|max:365',
            'monthly_price' => 'required|numeric|min:0',
            'stripe_price_id' => 'nullable|string|max:255',
            'display_order' => 'nullable|integer|min:0',
        ]);

        Plan::create([
            'name' => $request->name,
            'seat_limit' => (int) $request->seat_limit,
            'storage_limit_bytes' => (int) $request->storage_limit_gb * 1024 * 1024 * 1024,
            'trial_days' => (int) $request->trial_days,
            'monthly_price' => $request->monthly_price,
            'stripe_price_id' => $request->stripe_price_id,
            'display_order' => (int) $request->display_order,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('platform.plans.index')->with('success', __('Plan created successfully.'));
    }

    public function edit(Plan $plan)
    {
        return view('platform.plans.edit', compact('plan'));
    }

    public function update(Request $request, Plan $plan)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'seat_limit' => 'required|integer|min:1',
            'storage_limit_gb' => 'required|integer|min:1',
            'trial_days' => 'required|integer|min:0|max:365',
            'monthly_price' => 'required|numeric|min:0',
            'stripe_price_id' => 'nullable|string|max:255',
            'display_order' => 'nullable|integer|min:0',
        ]);

        $plan->update([
            'name' => $request->name,
            'seat_limit' => (int) $request->seat_limit,
            'storage_limit_bytes' => (int) $request->storage_limit_gb * 1024 * 1024 * 1024,
            'trial_days' => (int) $request->trial_days,
            'monthly_price' => $request->monthly_price,
            'stripe_price_id' => $request->stripe_price_id,
            'display_order' => (int) $request->display_order,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('platform.plans.index')->with('success', __('Plan updated successfully.'));
    }

    public function destroy(Plan $plan)
    {
        $plan->delete();

        return redirect()->route('platform.plans.index')->with('success', __('Plan deleted successfully.'));
    }
}
