<?php

namespace App\Http\Controllers;

use App\Models\SeatRequest;
use App\Models\StudioManagerAllocation;
use App\Services\NotificationCenterService;
use Illuminate\Http\Request;

class SeatRequestController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403, 'Permission Denied.');

        $seatRequests = SeatRequest::query()
            ->with(['studioAdmin', 'requestedBy', 'reviewedBy'])
            ->where('tenant_id', currentTenantId())
            ->latest()
            ->get();

        return view('admin.seat-requests.index', compact('seatRequests'));
    }

    public function myRequests()
    {
        abort_unless(auth()->user()->isStudioAdmin(), 403, 'Permission Denied.');

        $seatRequests = SeatRequest::query()
            ->where('tenant_id', currentTenantId())
            ->where('studio_admin_user_id', auth()->id())
            ->latest()
            ->get();

        return view('admin.seat-requests.my', compact('seatRequests'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->isStudioAdmin(), 403, 'Permission Denied.');

        $request->validate([
            'requested_employee_seats' => 'required|integer|min:1',
            'reason' => 'nullable|string|max:1000',
        ]);

        $seatRequest = SeatRequest::create([
            'tenant_id' => currentTenantId(),
            'studio_admin_user_id' => auth()->id(),
            'requested_by_user_id' => auth()->id(),
            'requested_employee_seats' => (int) $request->requested_employee_seats,
            'reason' => $request->reason,
            'status' => 'pending',
        ]);

        app(NotificationCenterService::class)->notifySeatRequestCreated($seatRequest);

        return redirect()->route('admin.seat-requests.mine')->with('success', __('Seat request submitted successfully.'));
    }

    public function approve(SeatRequest $seatRequest)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403, 'Permission Denied.');
        abort_if($seatRequest->tenant_id !== currentTenantId(), 403, 'Permission Denied.');

        if (!tenantCanAllocateEmployeeSeats(currentTenantId(), $seatRequest->requested_employee_seats, $seatRequest->studio_admin_user_id)) {
            return redirect()->route('admin.billing.index')->with('error', __('No free tenant seats are available. Please upgrade the subscription first.'));
        }

        $allocation = StudioManagerAllocation::firstOrCreate(
            [
                'tenant_id' => currentTenantId(),
                'studio_admin_user_id' => $seatRequest->studio_admin_user_id,
            ],
            [
                'employee_limit' => 0,
            ]
        );

        $allocation->employee_limit += $seatRequest->requested_employee_seats;
        $allocation->allocated_by_user_id = auth()->id();
        $allocation->save();

        $seatRequest->status = 'approved';
        $seatRequest->reviewed_by_user_id = auth()->id();
        $seatRequest->reviewed_at = now();
        $seatRequest->review_notes = __('Approved by tenant owner.');
        $seatRequest->save();

        app(NotificationCenterService::class)->notifySeatRequestApproved($seatRequest);

        return redirect()->route('admin.seat-requests.index')->with('success', __('Seat request approved.'));
    }

    public function reject(Request $request, SeatRequest $seatRequest)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403, 'Permission Denied.');
        abort_if($seatRequest->tenant_id !== currentTenantId(), 403, 'Permission Denied.');

        $seatRequest->status = 'rejected';
        $seatRequest->reviewed_by_user_id = auth()->id();
        $seatRequest->reviewed_at = now();
        $seatRequest->review_notes = $request->input('review_notes', __('Rejected by tenant owner.'));
        $seatRequest->save();

        app(NotificationCenterService::class)->notifySeatRequestRejected($seatRequest);

        return redirect()->route('admin.seat-requests.index')->with('success', __('Seat request rejected.'));
    }
}
