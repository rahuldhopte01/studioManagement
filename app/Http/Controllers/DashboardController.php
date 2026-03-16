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
        if (Auth::user()->isAbleTo('dashboard manage')) {
            if (Auth::user()->isEmployee()) {
                return redirect()->route('admin.new.chat');
            }

            if (Auth::user()->isSuperAdmin()) {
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


                $categories = Category::count();
                $open_ticket = Ticket::whereIn('status', $openStatuses)->count();
                $close_ticket = Ticket::where('status', '=', 'Closed')->count();
                $agents = User::whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])->count();

                // Category Wise Total Ticket Number Chart
                // $categoriesChart = Category::withCount('getTickets')->get();

                $categoriesChart = Category::withCount('getTickets')->whereHas('getTickets', function ($query) {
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
                    Ticket::query()->where('created_at', '>', now()->subYear())->get(['created_at'])
                );

                // Ticket Status wise Chart
                $statusChart = Ticket::all()->groupBy('status')->map(function ($tickets) {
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
                $priorityChart = Priority::withCount('getAllTickets')->get();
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
                $allAgents = User::withCount('getAssignTickets')->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])->get();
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


                return view('admin.dashboard.index', compact('categories', 'open_ticket', 'close_ticket', 'agents', 'chartData', 'monthData', 'statusData', 'priorityData', 'totalTicketAgentWise'));
            } else {

                $openStatuses = ['New Ticket', 'On Hold', 'In Progress', 'Waiting for Employee', 'Escalated'];
                $totalAssignTickets = Ticket::where('studio_id', currentStudioId())->count();
                $openTicket = Ticket::whereIn('status', $openStatuses)->where('studio_id', currentStudioId())->count();
                $closeTickets = Ticket::where('status', '=', 'Closed')->where('studio_id', currentStudioId())->count();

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
                return view('admin.users.dashboard', compact('openTicket', 'closeTickets', 'totalAssignTickets', 'chartData', 'statusData', 'priorityChart', 'priorityData', 'monthData'));
            }
        } else {
            return redirect()->back()->with('error', 'Permission Denied.');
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
