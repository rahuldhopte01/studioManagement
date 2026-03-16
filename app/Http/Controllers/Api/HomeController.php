<?php

namespace App\Http\Controllers\Api;

use App\Traits\ApiResponser;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Category;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    use ApiResponser;

    public function index(Request $request)
    {    
            $user         = $request->user();
            $categories   = applyStudioScope(Category::query(), 'studio_id', $user)->count();
            $ticketQuery  = ticketVisibleQuery($user);
            $openStatuses = ['New Ticket', 'On Hold', 'In Progress', 'Waiting for Employee', 'Escalated'];
            $open_ticket  = (clone $ticketQuery)->whereIn('status', $openStatuses)->count();
            $close_ticket = (clone $ticketQuery)->where('status', '=', 'Closed')->count();
            $agents       = getStudioAdminsQuery(currentStudioId($user))->count();
            $today_ticket = (clone $ticketQuery)->whereDate('created_at', Carbon::today())->count();
    
            // Latest Ticket
            $tickets      = ticketVisibleQuery($user)
            ->select('tickets.id','tickets.ticket_id','tickets.name','tickets.email','tickets.is_assign','tickets.studio_id','categories.name as category','categories.color as color','priorities.name as priority','tickets.subject','tickets.status','tickets.description','tickets.note','tickets.attachments')
            ->join('categories', 'categories.id', '=', 'tickets.category_id')
            ->leftJoin('priorities', 'priorities.id', '=', 'tickets.priority')
            ->orderBy('id', 'desc')->take(5)->get()
            ->map(function ($ticket) {            
                $attachments = json_decode($ticket->attachments, true) ?? [];
                if (!is_array($attachments)) {
                    $attachments = [];
                }
                $processed = [];
                foreach ($attachments as $filePath) {
                    if (!empty($filePath) && checkfile($filePath)) {
                        $processed[] = getfile($filePath);
                    } else {
                        $processed[] = getfile('uploads/users-avatar/avatar.png');
                    }
                }

                $ticket->attachments = $processed;
                return $ticket;
            });
            // Start Categories Analytics
            $categoriesChart = Ticket::select(
                [
                    'tickets.category_id',
                    'categories.name',
                    'categories.color',
                    DB::raw('count(*) as total'),
                ]
            )->join('categories', 'categories.id', '=', 'tickets.category_id')
                ->whereIn('tickets.studio_id', accessibleStudioIds($user))
                ->groupBy('categories.id')->get();
        
            $total_cat_ticket   = ticketVisibleQuery($user)->count();
    
            $chartData = [];
            if(count($categoriesChart) > 0)
            {
                foreach($categoriesChart as $category)
                {
                
                    $cat_ticket = round((float)(($category->total / 100) * $total_cat_ticket) * 100);
    
                    $chartData[]=[
                        'category' => $category->name,
                        'color'    => $category->color,
                        'value'    => $cat_ticket,
                    ];
                }
            }
            // End Categories Analytics
    
            // Start Ticket Analytics
            $anew_ticket    = (clone $ticketQuery)->whereDate('created_at', Carbon::today())->count();
            $aopen_ticket   = (clone $ticketQuery)->whereIn('status', $openStatuses)->count();
            $aclose_ticket  = (clone $ticketQuery)->where('status', '=', 'Closed')->count();
    
    
            $atotal_ticket  = $anew_ticket+$aopen_ticket+$aclose_ticket;
    
            if($atotal_ticket != 0)
            {
                $anew_ticket    = round((float)((100 * $anew_ticket)/$atotal_ticket));
                $aopen_ticket   = round((float)((100 * $aopen_ticket)/$atotal_ticket));
                $aclose_ticket  = round((float)((100 * $aclose_ticket)/$atotal_ticket));
            }

            $ticket_analytics = [
                'new_ticket'   => $anew_ticket,
                'open_ticket'  => $aopen_ticket,
                'close_ticket' => $aclose_ticket
            ];
            // End Ticket Analytics
    
            $datagrph = Ticket::getIncExpLineChartDate($user);
    
            $y[] = [
                'name'  =>"Open Ticket",
                'color' => "#6FD943",
                'data'  => $datagrph['open_ticket'],
            ];
            $y[] = [
                'name'  =>"Close Ticket",
                'color' => "#FF3a6e",
                'data'  => $datagrph['close_ticket'],
                ];
    
            $graph_data = [
                'x_axis' => $datagrph['day'],
                'y_axis' => $y
            ];                    
         
            if($user)
            {
                $user = [
                    'id'            => $user->id,
                    'studio_id'     => $user->studio_id,
                    'name'          => $user->name,
                    'email'         => $user->email,
                    'image_url'     => (isset($user->avatar) && checkfile($user->avatar)) ? getfile($user->avatar) : null,
                    'total_ticket'  => $today_ticket,
                ];
            }
    
            $statistics = [
                'category'     => $categories,
                'open_ticket'  => $open_ticket,
                'close_ticket' => $close_ticket,
                'agents'       => $agents
            ];
    
            $data = [
                'user_data'          => $user,
                'statistics'         => $statistics,
                'last_ticket'        => $tickets,
                'graph_data'         => $graph_data,
                'category_analytics' => $chartData,
                'ticket_analytics'   => $ticket_analytics
            ];
            return $this->success($data);
    }
}
