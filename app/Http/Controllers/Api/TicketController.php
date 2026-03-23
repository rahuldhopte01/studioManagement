<?php

namespace App\Http\Controllers\Api;

use App\Traits\ApiResponser;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Session;
use App\Mail\SendCloseTicket;
use App\Mail\SendTicket;
use Illuminate\Support\Facades\Mail;
use App\Models\User;
use App\Models\Ticket;
use App\Models\CustomField;
use App\Models\Conversion;
use App\Mail\SendTicketAdminReply;
use App\Models\Category;
use App\Models\Priority;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Services\TicketAssignmentService;

class TicketController extends Controller
{
    use ApiResponser;

    public function index(Request $request)
    {
        $ticket_query = ticketVisibleQuery()
        ->select(
            'tickets.id',
            'tickets.ticket_id',
            'tickets.name',
            'tickets.email',
            'tickets.is_assign',
            'categories.name as category',
            'categories.color as color',
            'priorities.name as priority',
            'tickets.subject',
            'tickets.status',
            'tickets.description',
            'tickets.mobile_no',
            'tickets.note',
            'tickets.attachments',
            'tickets.studio_id'
        )
        ->join('categories', 'categories.id', '=', 'tickets.category_id')
        ->leftJoin('priorities', 'priorities.id', '=', 'tickets.priority');

        $openStatuses = ['New Ticket', 'On Hold', 'In Progress', 'Waiting for Employee', 'Escalated'];

        if ($request->search) {
            $ticket_query->where(function ($q) use ($request) {
                $q->where('tickets.name', 'like', "%{$request->search}%")
                ->orWhere('tickets.ticket_id', 'like', "%{$request->search}%");
            });
        }

        if ($request->status || $request->period) {
            if ($request->period == "today") {
                $ticket_query->whereDate('tickets.created_at', '>', Carbon::now()->subDays(1)->toDateString());
            }
            if ($request->period == "week") {
                $ticket_query->whereDate('tickets.created_at', '>', Carbon::now()->subDays(7)->toDateString());
            }
            if ($request->period == "month") {
                $ticket_query->whereDate('tickets.created_at', '>', Carbon::now()->subDays(30)->toDateString());
            }
            if ($request->period == "progress") {
                $ticket_query->whereIn('tickets.status', $openStatuses);
            }
            if ($request->period == "closed") {
                $ticket_query->where('tickets.status', 'Closed');
            }
            if ($request->period == "hold") {
                $ticket_query->where('tickets.status', 'On Hold');
            }
        }

        $tickets = $ticket_query->paginate(10)->through(function ($ticket) {
            $ticket->attachments = json_decode($ticket->attachments, true) ?? [];
            if (!empty($ticket->attachments)) {
                $ticket->attachments = array_map(function ($attachment) {
                    return checkfile($attachment) ? getfile($attachment) : null;
                }, $ticket->attachments);
                $ticket->attachments = array_values(array_filter($ticket->attachments));
            }
            $ticket->loadMissing('assignedManagers:id', 'assignedEmployees:id');
            $ticket->primary_manager_id = (int) $ticket->is_assign;
            $ticket->manager_assignee_ids = $ticket->assignedManagers->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
            $ticket->employee_assignee_ids = $ticket->assignedEmployees->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
            return $ticket;
        });

        $ticket_in_progress = (clone $ticket_query)->where('tickets.status', 'In Progress')->get()->map(function ($ticket) {
            $ticket->attachments = json_decode($ticket->attachments, true) ?? [];
            return $ticket;
        });
        $ticket_waiting = (clone $ticket_query)->where('tickets.status', 'Waiting for Employee')->get()->map(function ($ticket) {
            $ticket->attachments = json_decode($ticket->attachments, true) ?? [];
            return $ticket;
        });
        $ticket_escalated = (clone $ticket_query)->where('tickets.status', 'Escalated')->get()->map(function ($ticket) {
            $ticket->attachments = json_decode($ticket->attachments, true) ?? [];
            return $ticket;
        });
        $ticket_hold = (clone $ticket_query)->where('tickets.status', 'On Hold')->get()->map(function ($ticket) {
            $ticket->attachments = json_decode($ticket->attachments, true) ?? [];
            return $ticket;
        });
        $ticket_close = (clone $ticket_query)->where('tickets.status', 'Closed')->get()->map(function ($ticket) {
            $ticket->attachments = json_decode($ticket->attachments, true) ?? [];
            return $ticket;
        });
        $ticket_new = (clone $ticket_query)->where('tickets.status', 'New Ticket')->get()->map(function ($ticket) {
            $ticket->attachments = json_decode($ticket->attachments, true) ?? [];
            return $ticket;
        });
        $ticket_resolved = (clone $ticket_query)->where('tickets.status', 'Resolved')->get()->map(function ($ticket) {
            $ticket->attachments = json_decode($ticket->attachments, true) ?? [];
            return $ticket;
        });

        $visibleTickets = ticketVisibleQuery(Auth::user());
        $new_ticket   = (clone $visibleTickets)->whereDate('created_at', Carbon::today())->count();
        $open_ticket  = (clone $visibleTickets)->whereIn('status', $openStatuses)->count();
        $close_ticket = (clone $visibleTickets)->where('status', '=', 'Closed')->count();

        $total_ticket = $new_ticket + $open_ticket + $close_ticket;

        if ($total_ticket != 0) {
            $new_ticket   = round((float)((100 * $new_ticket) / $total_ticket));
            $open_ticket  = round((float)((100 * $open_ticket) / $total_ticket));
            $close_ticket = round((float)((100 * $close_ticket) / $total_ticket));
        }

        $statistics = [
            'new_ticket'   => $new_ticket,
            'open_ticket'  => $open_ticket,
            'close_ticket' => $close_ticket,
        ];

        $status = [
            ['status' => 'New Ticket', 'ticket' => array_values($ticket_new->toArray())],
            ['status' => 'In Progress', 'ticket' => array_values($ticket_in_progress->toArray())],
            ['status' => 'Waiting for Employee', 'ticket' => array_values($ticket_waiting->toArray())],
            ['status' => 'Escalated', 'ticket' => array_values($ticket_escalated->toArray())],
            ['status' => 'On Hold', 'ticket' => array_values($ticket_hold->toArray())],
            ['status' => 'Resolved', 'ticket' => array_values($ticket_resolved->toArray())],
            ['status' => 'Closed', 'ticket' => array_values($ticket_close->toArray())],
        ];

        if ($tickets->count() > 0) {
            $data = [
                'status'      => $status,
                'ticket'      => $tickets,
                'analytics'   => $statistics
            ];
            return $this->success($data);
        } else {
            $data = [
                'ticket' => [],
            ];
            return $this->error($data, 'Data Not Found', 200);
        }
    }

    public function store(Request $request)
    {    
        $validation = [
            'name'        => 'required|string|max:255',
            'email'       => 'required|email|max:255',
            'priority_id' => ['required','numeric',
                                Rule::exists('priorities', 'id')->where(function ($query) {
                                    $query->where('created_by', creatorId())
                                        ->whereIn('studio_id', accessibleStudioIds(Auth::user()));
                                }),
                            ],
            'category_id' => ['required','numeric',
                                Rule::exists('categories', 'id')->where(function ($query) {
                                    $query->where('created_by', creatorId())
                                        ->whereIn('studio_id', accessibleStudioIds(Auth::user()));
                                }),
                            ],
            'is_assign'   => ['required','numeric',
                                Rule::exists('users', 'id')->where(function ($query) {
                                    $query->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])
                                        ->whereIn('studio_id', accessibleStudioIds(Auth::user()));
                                }),
                            ],
            'manager_assignee_ids' => 'nullable|array',
            'manager_assignee_ids.*' => 'nullable|numeric',
            'employee_assignee_ids' => 'nullable|array',
            'employee_assignee_ids.*' => 'nullable|numeric',
            'subject'     => 'required|string|max:255',
            'status'      => 'required',
            'description' => 'required',
            'mobile_no'   => 'nullable|regex:/^\+\d{1,3}\d{9,13}$/',
        ];

        if($request->hasfile('attachments'))
        {
            $validation['attachments.*'] = 'mimes:zip,rar,jpeg,jpg,png,gif,svg,pdf,txt,doc,docx,application/octet-stream,audio/mpeg,mpga,mp3,wav|max:204800';
        }

        $validator = Validator::make(
            $request->all(), $validation
        );

        if ($validator->fails()) {
            $messages = $validator->getMessageBag();
            $data     = [];
            return $this->error($data , $messages->first() , 200);
        }

        $post               = $request->all();
        $category = Category::query()
            ->where('id', $request->category_id)
            ->whereIn('studio_id', accessibleStudioIds(Auth::user()))
            ->first();
        $studioId = $category?->studio_id ?: (Auth::user()?->studio_id ?: defaultStudioId());
        $assignedStudioAdmin = User::query()
            ->where('id', $request->is_assign)
            ->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])
            ->where('studio_id', $studioId)
            ->first();
        $post['ticket_id']  = time();
        $post['created_by'] = Auth::check() ? Auth::user()->id : creatorId();
        $post['studio_id'] = $studioId;
        $post['priority'] = $request->priority_id;
        $post['category_id'] = $request->category_id;
        $post['is_ticket_assign_to_agent'] = $assignedStudioAdmin ? 'Assigned' : 'Unassigned';
        $data               = [];

        if ($request->hasfile('attachments')) {
            foreach ($request->file('attachments') as $filekey => $file) {
                $filenameWithExt = $file->getClientOriginalName();
                $filename        = pathinfo($filenameWithExt, PATHINFO_FILENAME);
                $extension       = $file->getClientOriginalExtension();
                $fileNameToStore = $filename . '_' . time() . '.' . $extension;
                $dir        = ('tickets/' . $post['ticket_id']);
                $path = multipleFileUpload($file, 'attachments', $fileNameToStore, $dir);

                if ($path['flag'] == 1) {
                    $data[] = $path['url'];
                }
            }
        }
        $post['attachments'] = json_encode($data);
        $ticket              = Ticket::create($post);
        try {
            $managerAssigneeIds = array_merge((array) $request->manager_assignee_ids, [$assignedStudioAdmin?->id]);
            app(TicketAssignmentService::class)->assign($ticket, $managerAssigneeIds, (array) $request->employee_assignee_ids, $assignedStudioAdmin?->id);
        } catch (\InvalidArgumentException $exception) {
            $ticket->delete();
            return $this->error([], $exception->getMessage(), 200);
        }

        CustomField::saveData($ticket, $request->custom_field);

        // Send Email to User
        try
        {
            Mail::to($ticket->email)->send(new SendTicket($ticket));
        }
        catch(\Exception $e)
        {
            // $error_msg = "E-Mail has been not sent due to SMTP configuration ";
        }

        // // Send Email to
        // if(isset($error_msg))
        // {
        //     Session::put('smtp_error', '<span class="text-danger ml-2">' . $error_msg . '</span>');
        // }
        // Session::put('ticket_id', ' <a class="text text-primary" target="_blank" href="' . route('home.view', \Illuminate\Support\Facades\Crypt::encrypt($ticket->ticket_id)) . '"><b>' . __('Your unique ticket link is this.') . '</b></a>');


        if(!empty($ticket)){

            $processedAttachments = [];
            $decoded = json_decode($ticket->attachments, true) ?? [];

            if (!empty($decoded)) {
                foreach ($decoded as $filePath) {
                    $processedAttachments[] = checkfile($filePath) ? getfile($filePath) : null;
                }
            }

            $ticket->attachments = $processedAttachments;
            $ticket->loadMissing('assignedManagers:id', 'assignedEmployees:id');
            $ticket->primary_manager_id = (int) $ticket->is_assign;
            $ticket->manager_assignee_ids = $ticket->assignedManagers->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
            $ticket->employee_assignee_ids = $ticket->assignedEmployees->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
            
            $data = [
                'ticket' => $ticket,
            ];
            return $this->success($data);
        }else{
            $data = [
                'ticket' => [],
            ];
            return $this->error($data , 'Data Not Found',200);
        }
    }

    public function update(Request $request)
    {        
        $validation = [
            'name'        => 'required|string|max:255',
            'email'       => 'required|email|max:255',
            'priority_id' => ['required','numeric',
                                Rule::exists('priorities', 'id')->where(function ($query) {
                                    $query->where('created_by', creatorId())
                                        ->whereIn('studio_id', accessibleStudioIds(Auth::user()));
                                }),
                            ],
            'category_id' => [
                'required',
                'numeric',
                Rule::exists('categories', 'id')->where(function ($query) {
                    $query->where('created_by', creatorId())
                        ->whereIn('studio_id', accessibleStudioIds(Auth::user()));
                }),
            ],
            'is_assign'   => [
                'required',
                'numeric',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])
                        ->whereIn('studio_id', accessibleStudioIds(Auth::user()));
                }),
            ],
            'manager_assignee_ids' => 'nullable|array',
            'manager_assignee_ids.*' => 'nullable|numeric',
            'employee_assignee_ids' => 'nullable|array',
            'employee_assignee_ids.*' => 'nullable|numeric',
            'subject'     => 'required|string|max:255',
            'status'      => 'required',
            'description' => 'required',
            'mobile_no'   => 'nullable|regex:/^\+\d{1,3}\d{9,13}$/',
        ];

        if($request->hasfile('attachments'))
        {
            $validation['attachments.*'] = 'mimes:zip,rar,jpeg,jpg,png,gif,svg,pdf,txt,doc,docx,application/octet-stream,audio/mpeg,mpga,mp3,wav|max:204800';
        }

        $validator = Validator::make(
            $request->all(), $validation
        );

        if ($validator->fails()) {
            $messages = $validator->getMessageBag();
            $data     = [];
            return $this->error($data , $messages->first() , 200);
        }

        $ticket = ticketVisibleQuery()->find($request->id);
        if($ticket)
        {
            $post = $request->all();
            $category = Category::query()
                ->where('id', $request->category_id)
                ->whereIn('studio_id', accessibleStudioIds(Auth::user()))
                ->first();
            $studioId = $category?->studio_id ?: $ticket->studio_id;
            $assignedStudioAdmin = User::query()
                ->where('id', $request->is_assign)
                ->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])
                ->where('studio_id', $studioId)
                ->first();
            $post['priority'] = $request->priority_id;
            $post['category_id'] = $request->category_id;
            $post['studio_id'] = $studioId;
            $post['is_assign'] = $assignedStudioAdmin?->id;
            $post['is_ticket_assign_to_agent'] = $assignedStudioAdmin ? 'Assigned' : 'Unassigned';
            $data               = [];
            if ($request->hasfile('attachments')) {
                foreach ($request->file('attachments') as $filekey => $file) {
                    $filenameWithExt = $file->getClientOriginalName();
                    $filename        = pathinfo($filenameWithExt, PATHINFO_FILENAME);
                    $extension       = $file->getClientOriginalExtension();
                    $fileNameToStore = $filename . '_' . time() . '.' . $extension;
                    $dir        = ('tickets/' . $ticket->ticket_id);
                    $path = multipleFileUpload($file, 'attachments', $fileNameToStore, $dir);
                    
                    if ($path['flag'] == 1) {
                        $data[] = $path['url'];
                    }
                }
            }
            $post['attachments'] = json_encode($data);
            $ticket->update($post);
            try {
                $managerAssigneeIds = array_merge((array) $request->manager_assignee_ids, [$assignedStudioAdmin?->id]);
                app(TicketAssignmentService::class)->assign($ticket, $managerAssigneeIds, (array) $request->employee_assignee_ids, $assignedStudioAdmin?->id);
            } catch (\InvalidArgumentException $exception) {
                return $this->error([], $exception->getMessage(), 200);
            }
            CustomField::saveData($ticket, $request->custom_field);

            // $error_msg = '';
            if($ticket->status == 'Closed')
            {
                // Send Email to User
                try
                {
                    Mail::to($ticket->email)->send(new SendCloseTicket($ticket));
                }
                catch(\Exception $e)
                {
                    // $error_msg = "E-Mail has been not sent due to SMTP configuration ";
                }
            }

            $processedAttachments = [];
            $decoded = json_decode($ticket->attachments, true) ?? [];
            if (!empty($decoded)) {
                foreach ($decoded as $filePath) {
                    $processedAttachments[] = checkfile($filePath) 
                        ? getfile($filePath) 
                        : null;
                }
            }
            $ticket->attachments = $processedAttachments;
            $ticket->loadMissing('assignedManagers:id', 'assignedEmployees:id');
            $ticket->primary_manager_id = (int) $ticket->is_assign;
            $ticket->manager_assignee_ids = $ticket->assignedManagers->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
            $ticket->employee_assignee_ids = $ticket->assignedEmployees->pluck('id')->map(fn ($id) => (int) $id)->values()->all();

            $data = ['ticket'=>$ticket];

            return $this->success($data);

        }
        else
        {
            $data    = ['ticket'=>$ticket];
            $message = "Ticket does not exist";
            return $this->error($data , $message , 200);
        }
    }

    public function destroy(Request $request)
    {
        $ticket = ticketVisibleQuery()->find($request->id);
        if($ticket){

            $ticket->delete();

            $data = [
                'ticket'=>[],
            ];
            return $this->success($data);
        }
        else
        {
            $message = "Ticket does not exist";
            return $this->error([] , $message , 200);
        }
    }

    public function openTicket(Request $request)
    {
        $ticket = ticketVisibleQuery()->find($request->id);
        if($ticket){

            $conversions = $ticket->conversions;

            $conversions_data = [];
            foreach($conversions as $conversion){

                $attachment  = json_decode($conversion->attachments, true);
                $attachments = [];
                if($attachment != null)
                {
                    foreach ($attachment as $key => $value) {
                        $attachments[]= (isset($value) && checkfile($value)) ? getfile($value) : null;
                    }
                }            

                $conversions_data[]=[
                    'id'            => $conversion->id != null ? $conversion->id :'',
                    'ticket_id'     => $conversion->ticket_id,
                    'description'   => $conversion->description,
                    'attachments'   => $attachments,
                    'email'         => $ticket->email,
                ];
            }

            $ticket=[
                'id'            => $ticket->id != null ? $ticket->id :'',
                'ticket_id'     => $ticket->ticket_id,
                'studio_id'     => $ticket->studio_id,
                'name'          => $ticket->name,
                'email'         => $ticket->email,
                'mobile_no'     => $ticket->mobile_no,
                'category'      => $ticket->getCategory->name,
                'color'         => $ticket->getCategory->color,
                'priority'      => optional($ticket->getPriority)->name,
                'subject'       => $ticket->subject,
                'status'        => $ticket->status,
                'description'   => $ticket->description,
                'attachments'   => isset($attachments)  ? $attachments : '',
                'note'          => $ticket->note,
            ];

            $data = [
                'ticket'        => $ticket,
                'conversion'    => $conversions_data,
            ];

            return $this->success($data);
        }
        else{
            $message = "Ticket does not exist";
            return $this->error([] , $message , 200);
        }
    }

    public function replayTicket(Request $request)
    {
        // $user = User::find($request->id);
        $user = Auth::user();
        if($user && $user->isAbleTo('ticket reply')) {
            $ticket = ticketVisibleQuery()->find($request->ticket_id);
            if($ticket) {
                $validation = ['reply_description' => ['required']];
                if ($request->hasfile('reply_attachments')) {
                    $validation['reply_attachments.*'] = 'mimes:zip,rar,jpeg,jpg,png,gif,svg,pdf,txt,doc,docx,application/octet-stream,audio/mpeg,mpga,mp3,wav|max:204800';
                }
                $validator = Validator::make(
                    $request->all(), $validation
                );

                if ($validator->fails()) {
                    $messages = $validator->getMessageBag();
                    $data     = [];
                    return $this->error($data , $messages->first() , 200);
                }

                $post                = [];
                $post['sender']      = (isset($user) && !$user->isEmployee()) ? $user->id : 'user';
                $post['ticket_id']   = $ticket->id;
                $post['description'] = $request->reply_description;

                $data = [];
                if ($request->hasfile('reply_attachments')) {
                    foreach ($request->file('reply_attachments') as $file) {
                        $fileName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                        $ext = $file->getClientOriginalExtension();
                        $filenameToStore = $fileName . '_' . time() . '.' . $ext;
        
                        $dir = 'tickets/' . $post['ticket_id'];
                        $path = multipleFileUpload($file, 'reply_attachments', $filenameToStore, $dir);
        
                        if ($path['flag'] == 1) {
                            $data[] = $path['url'];
                        }
                    }
                }
                $post['attachments'] = json_encode($data);

                $conversion = Conversion::create($post);
                $ticket->status = $user->isEmployee() ? 'In Progress' : 'Waiting for Employee';
                $ticket->save();

                // Send Email to User
                try {
                    Mail::to($ticket->email)->send(new SendTicketAdminReply($ticket,$conversion));
                }catch (\Exception $e){
                    // $error_msg = "E-Mail has been not sent due to SMTP configuration ";
                }

                $attachment  = json_decode($conversion->attachments, true);
                $attachments = [];
                if($attachment != null)
                {
                    foreach ($attachment as $key => $value) {
                        $attachments[]= (isset($value) && checkfile($value)) ? getfile($value) : null;
                    }
                }
                $conversion->attachments = $attachments;

                $data = [
                    'replay'=>$conversion,
                ];

                return $this->success($data);
            }else{
                $message = "Ticket does not exist";
                return $this->error([] , $message , 200);
            }
        }else{
            $message = "User does not exist";
            return $this->error([] , $message , 200);
        }

        $data = [
            'ticket'=>$ticket,
        ];

        return $this->success($data);
    }

    public function ticketStatus()
    {
        $status = Ticket::$statues;

        $data = [
            'status' => $status
        ];

        return $this->success($data);
    }

    public function getPriority()
    {
        $priorities = applyStudioScope(Priority::where('created_by', creatorId()))->get()->map(function ($priority) {
            return [
                'id' => $priority->id,
                'name' => $priority->name,
                'color' => $priority->color
            ];
        });

        $data = [
            'priorities' => $priorities
        ];

        return $this->success($data);
    }
}
