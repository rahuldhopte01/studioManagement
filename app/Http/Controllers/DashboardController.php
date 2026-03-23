<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Priority;
use App\Models\SubCategory;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Facades\AddonFacade as AddOnFacade;
use Illuminate\Support\Facades\File;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('2fa');
    }

    public function index(Request $request)
    {
        abort_unless(canAccessTenantDashboard(Auth::user()), 403, 'Permission Denied.');

        if (Auth::user()->isSuperAdmin()) {
            syncTenantStorageUsage(currentTenantId());
            $tenantSeatSummary = tenantSeatSummary();
            $tenantStorageSummary = tenantStorageSummary();
            $tenantUserSummary = tenantUserSummary();
            $tenantSyncDiagnostics = tenantUserSyncDiagnostics();
            $openStatuses = ['New Ticket', 'On Hold', 'In Progress', 'Waiting for Employee', 'Escalated'];

            // Check Migrations For Updater
            $alreadyRunnedMigrations = DB::table('migrations')->pluck('migration');
            $getAllModules = AddOnFacade::allModules();
            $baseMigrationsFiles = collect(File::glob(database_path('migrations/*.php')))
                ->map(function ($path) {
                    return File::name($path);
                });

            foreach ($getAllModules as $key => $module) {
                $directory = "packages/workdo/" . $module->name . "/src/Database/Migrations";
                $modulesMigrations = collect(File::glob("{$directory}/*.php"))->map(function ($path) {
                    return File::name($path);
                });

                // Merge Modules Migrations files with basecode migrations files collection
                $baseMigrationsFiles = $baseMigrationsFiles->merge($modulesMigrations);
            }
            // Count Total Pending Migrations
            $pendingMigrations = $baseMigrationsFiles->diff($alreadyRunnedMigrations);
            if (count($pendingMigrations) > 0) {
                return redirect()->route('LaravelUpdater::welcome');
            }


            $categories = Category::where('tenant_id', currentTenantId())->count();
            $open_ticket = Ticket::where('tenant_id', currentTenantId())->whereIn('status', $openStatuses)->count();
            $close_ticket = Ticket::where('tenant_id', currentTenantId())->where('status', '=', 'Closed')->count();
            $resolved_ticket = Ticket::where('tenant_id', currentTenantId())->where('status', '=', 'Resolved')->count();
            $agents = User::where('tenant_id', currentTenantId())->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])->count();

                // Category Wise Total Ticket Number Chart
                // $categoriesChart = Category::withCount('getTickets')->get();

                $categoriesChart = Category::where('tenant_id', currentTenantId())->withCount('getTickets')->whereHas('getTickets', function ($query) {
                    $query->where('tenant_id', currentTenantId());
                    $query->whereColumn('tickets.category_id', 'categories.id');
                })->get();

                $chartData = ['color' => [], 'name' => [], 'value' => []];
                foreach ($categoriesChart as $category) {
                    $chartData['name'][] = $category->name;
                    $chartData['value'][] = $category->get_tickets_count;
                    $chartData['color'][] = $category->color;
                }
                // Yearly Ticket Chart
                $monthData = $this->buildMonthlyTicketChartData(
                    Ticket::query()->where('tenant_id', currentTenantId())->where('created_at', '>', now()->subYear())->get(['created_at'])
                );

                // Ticket Status wise Chart
                $statusChart = Ticket::where('tenant_id', currentTenantId())->get()->groupBy('status')->map(function ($tickets) {
                    return $tickets->count();
                });
                $statusData = [
                    'name' => [],
                    'value' => []
                ];
                foreach ($statusChart as $key => $status) {
                    $statusData['name'][] = $key;
                    $statusData['value'][] = $status;
                }

                // Priority Wise Chart
                $priorityChart = Priority::where('tenant_id', currentTenantId())->withCount(['getAllTickets' => function ($query) {
                    $query->where('tenant_id', currentTenantId());
                }])->get();
                $priorityData = [
                    'name' => [],
                    'color' => [],
                    'value' => [],
                ];
                foreach ($priorityChart as $priority) {
                    $priorityData['name'][] = $priority->name;
                    $priorityData['value'][] = $priority->get_all_tickets_count;
                    $priorityData['color'][] = $priority->color;
                }

                // Total Number of Tickets Assign to the Agents.
                $allAgents = User::where('tenant_id', currentTenantId())->withCount('getAssignTickets')->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])->get();
                $agentNames = [];
                $totalTicketCount = [];
                foreach ($allAgents as $agent) {
                    $agentNames[] = $agent->name;
                    $totalTicketCount[] = $agent->get_assign_tickets_count;
                }
                $totalTicketAgentWise = [
                    'agent_names' => $agentNames,
                    'ticket_counts' => $totalTicketCount
                ];

                $subscriptionSummary = [
                    'plan_name' => optional(activeTenantSubscription())->plan?->name ?? __('No active plan'),
                    'seat_usage' => $tenantSeatSummary['used'],
                    'seat_limit' => $tenantSeatSummary['purchased'],
                    'seat_available' => $tenantSeatSummary['available'],
                    'manager_seats_used' => $tenantSeatSummary['manager_seats_used'],
                    'employee_seats_used' => $tenantSeatSummary['employee_seats_used'],
                    'allocated_employee_seats' => $tenantSeatSummary['allocated_employee_seats'],
                    'allocatable_employee_seats' => $tenantSeatSummary['allocatable_employee_seats'],
                    'storage_used_bytes' => $tenantStorageSummary['used_bytes'],
                    'storage_limit_bytes' => $tenantStorageSummary['purchased_bytes'],
                    'storage_remaining_bytes' => $tenantStorageSummary['remaining_bytes'],
                    'storage_used_gb' => $tenantStorageSummary['used_gb'],
                    'storage_limit_gb' => $tenantStorageSummary['purchased_gb'],
                    'storage_remaining_gb' => $tenantStorageSummary['remaining_gb'],
                    'pending_seat_requests' => \App\Models\SeatRequest::query()->where('tenant_id', currentTenantId())->where('status', 'pending')->count(),
                    'all_users' => $tenantUserSummary['all_users'],
                    'licensed_active_users' => $tenantUserSummary['licensed_active_users'],
                    'disabled_or_unlicensed_users' => $tenantUserSummary['disabled_or_unlicensed_users'],
                    'studio_admin_users' => $tenantUserSummary['studio_admin_users'],
                    'employee_users' => $tenantUserSummary['employee_users'],
                    'users_missing_manager_assignment' => $tenantSyncDiagnostics['users_missing_manager_assignment'],
                    'users_with_inactive_or_invalid_manager' => $tenantSyncDiagnostics['users_with_inactive_or_invalid_manager'],
                    'allocation_overflow_cases' => $tenantSyncDiagnostics['allocation_overflow_cases'],
                    'seat_summary_mismatch' => $tenantSyncDiagnostics['seat_summary_mismatch'],
                ];

            return view('admin.dashboard.index', compact('categories', 'open_ticket', 'close_ticket', 'resolved_ticket', 'agents', 'chartData', 'monthData', 'statusData', 'priorityData', 'totalTicketAgentWise', 'subscriptionSummary'));
        } else {
            syncTenantStorageUsage(currentTenantId());
            $tenantSeatSummary = tenantSeatSummary();
            $tenantStorageSummary = tenantStorageSummary();

                $openStatuses = ['New Ticket', 'On Hold', 'In Progress', 'Waiting for Employee', 'Escalated'];
                $totalAssignTickets = Ticket::where('studio_id', currentStudioId())->count();
                $openTicket = Ticket::whereIn('status', $openStatuses)->where('studio_id', currentStudioId())->count();
                $closeTickets = Ticket::where('status', '=', 'Closed')->where('studio_id', currentStudioId())->count();
                $resolvedTickets = Ticket::where('status', '=', 'Resolved')->where('studio_id', currentStudioId())->count();

                // Category Wise Total Ticket Number Chart
                $categoriesChart = Category::withCount('getTickets')
                    ->where('studio_id', currentStudioId())
                    ->whereHas('getTickets', function ($query) {
                        $query->where('studio_id', currentStudioId());
                    })->get();
                $chartData = ['color' => [], 'name' => [], 'value' => []];
                foreach ($categoriesChart as $category) {
                    $chartData['name'][] = $category->name;
                    $chartData['value'][] = $category->get_tickets_count;
                    $chartData['color'][] = $category->color;
                }

                //  Ticket StatusWise Total Number Of Tickets
                $statusChart = Ticket::where('studio_id', currentStudioId())->get()->groupBy('status')->map(function ($tickets) {
                    return $tickets->count();
                });
                $statusData = [
                    'name' => [],
                    'value' => []
                ];
                foreach ($statusChart as $key => $status) {
                    $statusData['name'][] = $key;
                    $statusData['value'][] = $status;
                }

                // Ticket Priority Wise Total Number Of Tickets
                $priorityChart = Ticket::where('studio_id', currentStudioId())
                    ->whereNotNull('priority')
                    ->with('getPriority')
                    ->get()
                    ->groupBy('priority');

                $groupedTickets = $priorityChart->map(function ($tickets, $priorityId) {
                    $priorityName = isset($tickets->first()->getPriority) ? $tickets->first()->getPriority->name : '';
                    $priorityColor = isset($tickets->first()->getPriority) ? $tickets->first()->getPriority->color : '';

                    return [
                        'priority_name' => $priorityName,
                        'total_tickets' => $tickets->count(),
                        'color' => $priorityColor,
                    ];
                });


                $priorityData = [
                    'name' => [],
                    'color' => [],
                    'value' => [],
                ];
                foreach ($groupedTickets as $priority) {
                    $priorityData['name'][] = $priority['priority_name'];
                    $priorityData['value'][] = $priority['total_tickets'];
                    $priorityData['color'][] = $priority['color'];
                }

                $monthData = $this->buildMonthlyTicketChartData(
                    Ticket::query()
                        ->where('created_at', '>', now()->subYear())
                        ->where('studio_id', currentStudioId())
                        ->get(['created_at'])
                );
                $seatSummary = [
                    'employee_limit' => managerEmployeeLimit(),
                    'employee_used' => managerUsedEmployeeSeats(),
                    'employee_available' => managerAvailableEmployeeSlots(),
                    'assigned_users' => User::query()
                        ->where('tenant_id', currentTenantId())
                        ->where('studio_id', currentStudioId())
                        ->where('parent', Auth::id())
                        ->whereIn('type', [User::ROLE_EMPLOYEE, 'customer'])
                        ->count(),
                    'pending_requests' => \App\Models\SeatRequest::query()->where('tenant_id', currentTenantId())->where('studio_admin_user_id', Auth::id())->where('status', 'pending')->count(),
                    'tenant_seat_limit' => $tenantSeatSummary['purchased'],
                    'tenant_seat_used' => $tenantSeatSummary['used'],
                    'tenant_seat_available' => $tenantSeatSummary['available'],
                    'storage_used_bytes' => $tenantStorageSummary['used_bytes'],
                    'storage_limit_bytes' => $tenantStorageSummary['purchased_bytes'],
                    'storage_remaining_bytes' => $tenantStorageSummary['remaining_bytes'],
                    'storage_used_gb' => $tenantStorageSummary['used_gb'],
                    'storage_limit_gb' => $tenantStorageSummary['purchased_gb'],
                    'storage_remaining_gb' => $tenantStorageSummary['remaining_gb'],
                ];
            return view('admin.users.dashboard', compact('openTicket', 'closeTickets', 'resolvedTickets', 'totalAssignTickets', 'chartData', 'statusData', 'priorityChart', 'priorityData', 'monthData', 'seatSummary'));
        }
    }

    private function buildMonthlyTicketChartData($tickets)
    {
        $monthTotals = $tickets
            ->groupBy(function ($ticket) {
                return optional($ticket->created_at)->format('Y-m');
            })
            ->map(function ($group) {
                return $group->count();
            });

        $monthData = [];
        $start = now()->startOfYear();

        for ($i = 0; $i <= 11; $i++) {
            $monthKey = $start->format('Y-m');
            $monthData[$start->format('M')] = $monthTotals->get($monthKey, 0);
            $start->addMonth();
        }

        return $monthData;
    }
}
