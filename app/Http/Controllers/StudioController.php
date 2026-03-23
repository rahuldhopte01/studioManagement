<?php

namespace App\Http\Controllers;

use App\Models\Studio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudioController extends Controller
{
    public function index()
    {
        if (!Auth::user()->isAbleTo('studio manage')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $studios = Studio::query()
            ->where('tenant_id', currentTenantId())
            ->orderBy('name')
            ->get();

        return view('admin.studios.index', compact('studios'));
    }

    public function create()
    {
        if (!Auth::user()->isAbleTo('studio create')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('admin.studios.create');
    }

    public function store(Request $request)
    {
        if (!Auth::user()->isAbleTo('studio create')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'operating_hours' => 'nullable|string',
            'capacity' => 'nullable|integer|min:0',
            'staffing_limit' => 'nullable|integer|min:0',
            'live_operational_snapshot' => 'nullable|string',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['created_by'] = creatorId();
        $validated['tenant_id'] = currentTenantId();

        Studio::create($validated);

        return redirect()->route('admin.studios.index')->with('success', __('Studio created successfully.'));
    }

    public function edit(Studio $studio)
    {
        if (!Auth::user()->isAbleTo('studio edit')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        abort_if($studio->tenant_id !== currentTenantId(), 403, 'Permission Denied.');

        return view('admin.studios.edit', compact('studio'));
    }

    public function update(Request $request, Studio $studio)
    {
        if (!Auth::user()->isAbleTo('studio edit')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        abort_if($studio->tenant_id !== currentTenantId(), 403, 'Permission Denied.');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'operating_hours' => 'nullable|string',
            'capacity' => 'nullable|integer|min:0',
            'staffing_limit' => 'nullable|integer|min:0',
            'live_operational_snapshot' => 'nullable|string',
        ]);

        $validated['is_active'] = $request->boolean('is_active', false);

        $studio->update($validated);

        return redirect()->route('admin.studios.index')->with('success', __('Studio updated successfully.'));
    }

    public function destroy(Studio $studio)
    {
        if (!Auth::user()->isAbleTo('studio delete')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        abort_if($studio->tenant_id !== currentTenantId(), 403, 'Permission Denied.');

        if ($studio->users()->exists() || $studio->tickets()->exists()) {
            return redirect()->back()->with('error', __('Studio can not be deleted while users or tickets are assigned to it.'));
        }

        $studio->delete();

        return redirect()->route('admin.studios.index')->with('success', __('Studio deleted successfully.'));
    }
}
