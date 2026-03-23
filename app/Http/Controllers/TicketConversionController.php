<?php

namespace App\Http\Controllers;

use App\Events\TicketReply;
use App\Events\UpdateTicketStatus;
use App\Models\Category;
use App\Models\Conversion;
use App\Models\CustomField;
use App\Models\Priority;
use App\Models\TicketAudit;
use App\Services\NotificationCenterService;
use App\Services\TicketAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Workdo\FacebookChat\Http\Controllers\SendFacebookMessageController;
use Workdo\InstagramChat\Http\Controllers\SendInstagramMessageController;
use Workdo\TicketNumber\Entities\TicketNumber;
use Workdo\WhatsAppChatBotAndChat\Entities\UserState;
use Workdo\WhatsAppChatBotAndChat\Http\Controllers\SendWhatsAppMessageController;

class TicketConversionController extends Controller
{
    public function __construct(
        protected NotificationCenterService $notificationCenter
    ) {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        abort_unless(canAccessConversationPortal(Auth::user()), 403, 'Permission Denied.');

        $viewMode = $this->resolveViewMode($request);
        $tikcettype = Ticket::getTicketTypes();
        $settings = getCompanyAllSettings();
        $activeTicketCount = $this->conversationTicketBaseQuery('active')->count();
        $historyTicketCount = $this->conversationTicketBaseQuery('history')->count();
        $tickets = $this->conversationTicketBaseQuery($viewMode)
            ->with('getAgentDetails', 'getCategory', 'getPriority', 'getTicketCreatedBy');

        if ($request->tikcettype != null) {
            if ($request->tikcettype == "Unassigned" || $request->tikcettype == "Assigned") {
                $tickets->where('is_ticket_assign_to_agent', $request->tikcettype);
            } else {
                $tickets->where('type', $request->tikcettype);
            }
        }

        if ($request->priority != null) {
            $tickets->where('priority', $request->priority);
        }

        if ($viewMode === 'active' && $request->status != null) {
            $tickets->where('status', $request->status);
        }

        if ($request->tags != null) {
            $tickets->whereRaw("FIND_IN_SET(?, tags_id)", [$request->tags]);
        }


        $tickets = $tickets->orderBy('id', 'desc')->get();

        $totalticket = $tickets->count();
        $ticketsWithMessages = $tickets->map(function ($ticket) {
            $latestMessage = $ticket->latestMessages($ticket->id);
            $unreadMessageCount = $ticket->unreadMessge($ticket->id)->count();
            $ticket->tag = $ticket->getTagsAttribute();
            $ticket->latest_message = $latestMessage;
            $ticket->unread = $unreadMessageCount;
            $ticket->ticket_id = moduleIsActive('TicketNumber') ? TicketNumber::ticketNumberFormat($ticket->id) : $ticket->ticket_id;
            return $ticket;
        });

        if ($request->ajax()) {
            return response()->json([
                'tickets' => $ticketsWithMessages,
            ]);
        }
        $priorities = applyStudioScope(Priority::where('created_by', creatorId()))->get();


        $pageTitle = $viewMode === 'history' ? __('Ticket History') : __('Manage Conversations');

        return view('admin.chats.new-chat', compact(
            'tickets',
            'tikcettype',
            'totalticket',
            'settings',
            'priorities',
            'viewMode',
            'activeTicketCount',
            'historyTicketCount',
            'pageTitle'
        ));
    }

    public function history(Request $request)
    {
        $request->merge(['view' => 'history']);

        return $this->index($request);
    }


    public function getallTicket(Request $request)
    {
        $tickets = $this->conversationTicketBaseQuery($this->resolveViewMode($request))
            ->where('id', '<', $request->lastTicketId)
            ->when($request->ticketType, function ($query, $ticketType) {
                if ($ticketType === 'Unassigned' || $ticketType === 'Assigned') {
                    return $query->where('is_ticket_assign_to_agent', $ticketType);
                }

                return $query->where('type', $ticketType);
            })
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();
        $ticketsWithMessages = $tickets->map(function ($ticket) {
            $latestMessage = $ticket->latestMessages($ticket->id);
            $unreadMessageCount = $ticket->unreadMessge($ticket->id)->count();
            $ticket->tag = $ticket->getTagsAttribute();
            $ticket->latest_message = $latestMessage;
            $ticket->unread = $unreadMessageCount;
            $ticket->ticket_id = moduleIsActive('TicketNumber') ? TicketNumber::ticketNumberFormat($ticket->id) : $ticket->ticket_id;
            return $ticket;
        });

        return response()->json([
            'tickets' => $ticketsWithMessages,
        ]);
    }

    public function getticketDetails($ticket_id)
    {
        $ticket = ticketVisibleQuery()
            ->with(['conversions', 'assignedManagers', 'assignedEmployees', 'audits.performer'])
            ->find($ticket_id);

        if ($ticket) {
            $conversions = Conversion::where('ticket_id', $ticket_id)->get();
            foreach ($conversions as $conversion) {

                $conversion = Conversion::find($conversion->id);
                $conversion->is_read = 1;
                $conversion->update();
            }


            $status = $ticket->status;
            $users = getStudioAdminsQuery($ticket->studio_id)->get();
            $employees = getStudioEmployeesQuery($ticket->studio_id)->get();
            $categories = Category::where('created_by', creatorId())
                ->where('studio_id', $ticket->studio_id)
                ->get();
            $categoryTree = buildCategoryTree($categories);
            $priorities = Priority::where('created_by', creatorId())
                ->where('studio_id', $ticket->studio_id)
                ->get();
            $tikcettype = Ticket::getTicketTypes();
            $customFields = CustomField::where('id', '>', '7')->get();
            $settings = getCompanyAllSettings();
            $isHistoryMode = request()->get('view') === 'history' || $ticket->status === 'Resolved';
            $canReopenResolved = $ticket->status === 'Resolved' && (Auth::user()->isSuperAdmin() || Auth::user()->isStudioAdmin());
            $resolvedAudit = $ticket->audits->where('action', 'resolved')->sortByDesc('created_at')->first();
            $reopenedAudits = $ticket->audits->where('action', 'reopened')->sortByDesc('created_at')->values();
            $historySummary = [
                'resolved_at' => $ticket->reslove_at,
                'resolved_by' => optional(optional($resolvedAudit)->performer)->name,
                'last_updated_at' => $ticket->updated_at,
                'reopened_count' => $reopenedAudits->count(),
                'last_reopened_at' => optional($reopenedAudits->first())->created_at,
                'last_reopened_by' => optional(optional($reopenedAudits->first())->performer)->name,
            ];

            if (moduleIsActive('TicketNumber')) {
                $ticketNumber = TicketNumber::ticketNumberFormat($ticket->id);
            } else {
                $ticketNumber = $ticket->ticket_id;
            }

            $tickethtml = view('admin.chats.new-chat-messge', compact(
                'ticket',
                'users',
                'employees',
                'categoryTree',
                'priorities',
                'tikcettype',
                'customFields',
                'settings',
                'isHistoryMode',
                'canReopenResolved',
                'historySummary'
            ))->render();


            $response = [
                'tickethtml' => $tickethtml,
                'status' => $status,
                'unread_message_count' => $ticket->unreadMessge($ticket_id)->count(),
                'tag' => $ticket->getTagsAttribute(),
                'ticketNumber' => $ticketNumber,
                'currentTicket' => $ticket,
                'encryptedTicketId' => encrypt($ticket->ticket_id),
                'is_history_mode' => $isHistoryMode,
                'can_reopen_resolved' => $canReopenResolved,
                'reopen_url' => route('admin.ticket.reopen', ['id' => $ticket->id]),
            ];
            return json_encode($response);
        } else {
            $response['status'] = 'error';
            $response['message'] = __('Ticket not found');
            return $response;
        }
    }

    public function statusChange(Request $request, $id)
    {
        $user = Auth::user();
        if (Auth::user()->isAbleTo('ticket edit')) {
            $status = $request->status;
            $ticket = ticketVisibleQuery()->find($id);
            $settings = getCompanyAllSettings();
            if ($ticket) {
                if ($ticket->status === 'Resolved') {
                    return [
                        'status' => 'error',
                        'message' => __('Resolved tickets can only be reopened.'),
                    ];
                }

                $oldStatus = $ticket->status;
                $ticket->status = $status;
                if ($status == 'Resolved') {
                    $ticket->reslove_at = now();
                }
                $ticket->save();
                $this->auditTicket($ticket, 'status_changed', ['status' => $oldStatus], ['status' => $ticket->status]);
                if ($status === 'Resolved') {
                    $this->auditTicket($ticket, 'resolved', ['status' => $oldStatus], ['status' => $ticket->status], __('Ticket marked as resolved.'));
                }
                event(new UpdateTicketStatus($ticket, $request));
                if ($status == 'Closed') {
                    // Send Email To The Ticket User
                    $error_msg = '';
                    sendTicketEmail('Ticket Close', $settings, $ticket, $ticket, $error_msg);
                }

                $this->notificationCenter->notifyTicketStatusChanged(
                    $ticket->fresh(['assignedManagers', 'assignedEmployees', 'getTicketCreatedBy', 'getAgentDetails']),
                    $oldStatus,
                    $ticket->status,
                    $user
                );


                $data['status'] = 'success';
                $data['message'] = __('Ticket status changed successfully.');
                $data['redirect_url'] = $status === 'Resolved'
                    ? route('admin.ticket-history', ['ticket_id' => $ticket->id])
                    : route('admin.new.chat', ['ticket_id' => $ticket->id, 'view' => 'active']);
                return $data;
            } else {
                $data['status'] = 'error';
                $data['message'] = __('Ticket not found');
                return $data;
            }
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Permission Denied.');
            return $data;
        }
    }

    public function reopen(Request $request, $id)
    {
        $user = Auth::user();

        if (!$user || !($user->isSuperAdmin() || $user->isStudioAdmin())) {
            return response()->json([
                'status' => 'error',
                'message' => __('Permission Denied.'),
            ], 403);
        }

        $ticket = ticketVisibleQuery()->find($id);

        if (!$ticket) {
            return response()->json([
                'status' => 'error',
                'message' => __('Ticket not found'),
            ], 404);
        }

        if ($ticket->status !== 'Resolved') {
            return response()->json([
                'status' => 'error',
                'message' => __('Only resolved tickets can be reopened.'),
            ]);
        }

        $oldStatus = $ticket->status;
        $ticket->status = 'In Progress';
        $ticket->reslove_at = null;
        $ticket->save();

        $this->auditTicket($ticket, 'status_changed', ['status' => $oldStatus], ['status' => $ticket->status]);
        $this->auditTicket($ticket, 'reopened', ['status' => $oldStatus], ['status' => $ticket->status], __('Ticket reopened.'));
        event(new UpdateTicketStatus($ticket, $request));

        $this->notificationCenter->notifyTicketStatusChanged(
            $ticket->fresh(['assignedManagers', 'assignedEmployees', 'getTicketCreatedBy', 'getAgentDetails']),
            $oldStatus,
            $ticket->status,
            $user
        );

        return response()->json([
            'status' => 'success',
            'message' => __('Ticket reopened successfully.'),
            'redirect_url' => route('admin.new.chat', ['ticket_id' => $ticket->id, 'view' => 'active']),
        ]);
    }


    public function replystore(Request $request, $ticket_id)
    {
        $user = Auth::user();

        if ($user->isAbleTo('ticket reply')) {

            $ticket = ticketVisibleQuery()->find($ticket_id);
            $description = $request->reply_description;

            if ($ticket) {
                if ($ticket->status === 'Resolved') {
                    return response()->json([
                        'status' => 'error',
                        'message' => __('Resolved tickets are read-only until reopened.'),
                    ]);
                }
                if ($description !== null || $request->hasfile('reply_attachments')) {
                    if ($ticket->type === 'Whatsapp' && UserState::where('ticket_id', $ticket->id)->where('state', 'existing_chat')->exists() && moduleIsActive('WhatsAppChatBotAndChat')) {
                        $whatsappController = new SendWhatsAppMessageController();
                        $response = $whatsappController->sendMessage($request, $ticket, $user);
                        return $response;
                    } elseif ($ticket->type === 'Instagram' && moduleIsActive('InstagramChat')) {
                        $instagramController = new SendInstagramMessageController();
                        $response = $instagramController->sendMessage($request, $ticket, $user);
                        return $response;
                    } elseif ($ticket->type === 'Facebook' && moduleIsActive('FacebookChat')) {
                        $facebookController = new SendFacebookMessageController();
                        $response = $facebookController->sendMessage($request, $ticket, $user);
                        return $response;
                    } else {
                        if ($request->hasfile('reply_attachments')) {
                            $validation['reply_attachments.*'] = 'mimes:zip,rar,jpeg,jpg,png,gif,svg,pdf,txt,doc,docx,application/octet-stream,audio/mpeg,mpga,mp3,wav|max:204800';
                            $this->validate($request, $validation);
                        }

                        $conversion = new Conversion();
                        if (moduleIsActive('CustomerLogin') && Auth::user()->isEmployee()) {
                            $conversion->sender = 'user';
                        } else {
                            $conversion->sender = isset($user) ? $user->id : 'user';
                        }
                        $conversion->ticket_id = $ticket->id;
                        $conversion->description = $request->reply_description;

                        if ($request->hasfile('reply_attachments')) {
                            $attachment = $this->handleFileUpload($request, $ticket);
                            if (isset($attachment['status']) && $attachment['status'] == 'error') {
                                return response()->json([
                                    'status' => 'error',
                                    'message' => $attachment['message'],
                                ]);
                            }
                            $conversion->attachments = isset($attachment) ? json_encode($attachment) : '';
                        }

                        $conversion->save();
                        $previousStatus = $ticket->status;
                        $ticket->status = $user->isEmployee() ? 'In Progress' : 'Waiting for Employee';
                        $ticket->save();
                        $this->auditTicket($ticket, 'reply_added', ['status' => $previousStatus], ['status' => $ticket->status]);

                        event(new TicketReply($conversion, $request));
                        $settings = getCompanyAllSettings();
                        // Manage Pusher
                        manageAdminToFrontPusher($conversion, $ticket);

                        $ticket = $ticket->fresh(['assignedManagers', 'assignedEmployees', 'getTicketCreatedBy', 'getAgentDetails']);
                        $this->notificationCenter->notifyTicketReply($ticket, $conversion, $user);
                        if ($previousStatus !== $ticket->status) {
                            $this->notificationCenter->notifyTicketStatusChanged(
                                $ticket,
                                $previousStatus,
                                $ticket->status,
                                $user
                            );
                        }

                        // **Email Notifications**
                        $error_msg = '';
                        if ($ticket->type != 'Mail') {
                            sendTicketEmail('Reply Mail To Customer', $settings, $ticket, $request, $error_msg);
                        }

                        return response()->json([
                            'converstation' => $conversion,
                            'new_message' => $conversion->description ?? '',
                            'timestamp' => \Carbon\Carbon::parse($conversion->created_at)->format('l h:ia'),
                            'sender_name' => $conversion->replyBy()->name,
                            'attachments' => json_decode($conversion->attachments),
                            'baseUrl' => env('APP_URL'),
                        ]);
                    }
                }
            } else {
                $data['status'] = 'error';
                $data['message'] = __('Ticket Not Found.');
                return $data;
            }
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Permission Denied.');
            return $data;
        }
    }


    // Handle File Uploading
    protected function handleFileUpload(Request $request, $ticket)
    {
        $data = [];
        $errors = [];
        if ($request->hasfile('reply_attachments')) {
            foreach ($request->file('reply_attachments') as $file) {
                $fileName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $ext = $file->getClientOriginalExtension();
                $filenameToStore = $fileName . '_' . time() . '.' . $ext;

                $dir = 'tickets/' . $ticket->ticket_id;
                $path = multipleFileUpload($file, 'reply_attachments', $filenameToStore, $dir);

                if ($path['flag'] == 1) {
                    $data[] = $path['url'];
                } elseif ($path['flag'] == 0) {
                    $errors['status'] = 'error';
                    $errors['message'] = __($path['msg']);
                    return $errors;
                }
            }
        }

        return $data;
    }

    public function ticketNote(Request $request, $ticketId)
    {
        if (Auth::user()->isAbleTo('tiketnote store')) {
            $ticket = ticketVisibleQuery()->where('id', $ticketId)->first();
            if ($ticket) {
                $settings = getCompanyAllSettings();
                return view('admin.chats.private-note', compact('ticket', 'settings'));
            } else {
                return response()->json(['error' => __('Ticket Not Found.')], 401);
            }
        } else {
            return response()->json(['error' => __('Permission Denied.')], 401);
        }
    }

    public function ticketNoteStore(Request $request, $ticketId)
    {
        if (Auth::user()->isAbleTo('tiketnote store')) {
            $ticket = ticketVisibleQuery()->where('id', $ticketId)->first();
            if ($ticket) {
                if ($ticket->status === 'Resolved') {
                    return response()->json([
                        'status' => false,
                        'message' => __('Resolved tickets are read-only until reopened.')
                    ]);
                }
                $oldNote = $ticket->note;
                $ticket->note = $request->ticketPrivatnote ?? '';
                $ticket->save();
                $this->auditTicket($ticket, 'note_updated', ['note' => $oldNote], ['note' => $ticket->note]);
                return response()->json([
                    'status' => true,
                    'message' => __('Private Note Save Successfully.')
                ]);
            } else {
                return response()->json([
                    'status' => false,
                    'message' => __('Ticket Not Found.')
                ]);
            }
        } else {
            return response()->json([
                'status' => false,
                'message' => __('Permission Denied.')
            ]);
        }
    }

    public function assignChange(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user || !($user->isSuperAdmin() || $user->isStudioAdmin())) {
            return [
                'status' => 'error',
                'message' => __('Permission Denied.'),
            ];
        }

        $ticket = ticketVisibleQuery()->find($id);
        if ($ticket) {
            if ($ticket->status === 'Resolved') {
                return [
                    'status' => 'error',
                    'message' => __('Resolved tickets are read-only until reopened.'),
                ];
            }
            try {
                $oldAssign = $ticket->is_assign;
                $assignmentService = app(TicketAssignmentService::class);
                $assignmentSummary = $assignmentService->assign(
                    $ticket,
                    (array) $request->input('assign', []),
                    (array) $request->input('employee_assign', []),
                    $ticket->is_assign
                );

                $this->auditTicket(
                    $ticket,
                    'assigned',
                    [
                        'is_assign' => $oldAssign,
                        'manager_assignee_ids' => $assignmentSummary['old_manager_ids'],
                        'employee_assignee_ids' => $assignmentSummary['old_employee_ids'],
                    ],
                    [
                        'is_assign' => $assignmentSummary['primary_manager_id'],
                        'manager_assignee_ids' => $assignmentSummary['new_manager_ids'],
                        'employee_assignee_ids' => $assignmentSummary['new_employee_ids'],
                    ]
                );

                broadcastTicketAssignmentPusher(
                    $ticket->fresh(['assignedManagers', 'assignedEmployees']),
                    array_values(array_unique(array_merge(
                        $assignmentSummary['new_manager_ids'],
                        $assignmentSummary['new_employee_ids']
                    )))
                );

                $this->notificationCenter->notifyTicketAssignmentChanged(
                    $ticket->fresh(['assignedManagers', 'assignedEmployees', 'getTicketCreatedBy', 'getAgentDetails', 'studio', 'tenant']),
                    $assignmentSummary,
                    $user
                );

                return [
                    'status' => 'success',
                    'message' => __('Ticket assignment updated successfully.'),
                ];
            } catch (\InvalidArgumentException $exception) {
                return [
                    'status' => 'error',
                    'message' => $exception->getMessage(),
                ];
            }
        } else {
            return [
                'status' => 'error',
                'message' => __('Ticket not found'),
            ];
        }
    }


    public function categoryChange(Request $request, $id)
    {

        $category = $request->category;
        $ticket = ticketVisibleQuery()->find($id);
        if ($ticket) {
            if ($ticket->status === 'Resolved') {
                $data['status'] = 'error';
                $data['message'] = __('Resolved tickets are read-only until reopened.');
                return $data;
            }
            $categoryModel = Category::query()
                ->where('id', $category)
                ->where('studio_id', $ticket->studio_id)
                ->first();
            if (!$categoryModel) {
                $data['status'] = 'error';
                $data['message'] = __('Selected category was not found in this studio.');
                return $data;
            }
            $oldCategory = $ticket->category_id;
            $ticket->category_id = $category;
            $ticket->save();
            $this->auditTicket($ticket, 'category_changed', ['category_id' => $oldCategory], ['category_id' => $ticket->category_id]);

            $data['status'] = 'success';
            $data['message'] = __('Ticket category change successfully.');
            return $data;
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Ticket not found');
            return $data;
        }
    }

    public function priorityChange(Request $request, $id)
    {
        $priority = $request->priority;
        $ticket = ticketVisibleQuery()->find($id);
        if ($ticket) {
            if ($ticket->status === 'Resolved') {
                $data['status'] = 'error';
                $data['message'] = __('Resolved tickets are read-only until reopened.');
                return $data;
            }
            $priorityModel = Priority::query()
                ->where('id', $priority)
                ->where('studio_id', $ticket->studio_id)
                ->first();
            if (!$priorityModel) {
                $data['status'] = 'error';
                $data['message'] = __('Selected priority was not found in this studio.');
                return $data;
            }
            $oldPriority = $ticket->priority;
            $ticket->priority = $priority;
            $ticket->save();
            $this->auditTicket($ticket, 'priority_changed', ['priority' => $oldPriority], ['priority' => $ticket->priority]);

            $data['status'] = 'success';
            $data['message'] = __('Ticket priority  change successfully.');
            return $data;
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Ticket not found');
            return $data;
        }
    }

    // ticket name change

    public function ticketnameChange(Request $request, $id)
    {
        $ticket = ticketVisibleQuery()->find($id);

        if ($ticket) {
            if ($ticket->status === 'Resolved') {
                return response()->json([
                    'status' => 'error',
                    'message' => __('Resolved tickets are read-only until reopened.')
                ]);
            }
            $validation = [
                'name' => 'required|string|max:255',
            ];

            $validator = Validator::make($request->all(), $validation);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first('name')
                ]);
            }

            $oldName = $ticket->name;
            $ticket->name = $request->name;
            $ticket->save();
            $this->auditTicket($ticket, 'name_changed', ['name' => $oldName], ['name' => $ticket->name]);

            $data['status'] = 'success';
            $data['message'] = __('Ticket name changed successfully.');
            return response()->json($data);
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Ticket not found');
            return response()->json($data);
        }
    }

    // ticket email change
    public function ticketemailChange(Request $request, $id)
    {
        $ticket = ticketVisibleQuery()->find($id);

        if ($ticket) {
            if ($ticket->status === 'Resolved') {
                return response()->json([
                    'status' => 'error',
                    'message' => __('Resolved tickets are read-only until reopened.')
                ]);
            }
            $validation = [
                'email' => 'required|string|email|max:255',
            ];

            $validator = Validator::make($request->all(), $validation);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first('email')
                ]);
            }
            $oldEmail = $ticket->email;
            $ticket->email = $request->email;
            $ticket->save();
            $this->auditTicket($ticket, 'email_changed', ['email' => $oldEmail], ['email' => $ticket->email]);
            $data['status'] = 'success';
            $data['message'] = __('Ticket email change successfully.');
            return response()->json($data);
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Ticket not found');
            return response()->json($data);
        }
    }


    // ticket subject change

    public function ticketsubChange(Request $request, $id)
    {
        $ticket = ticketVisibleQuery()->find($id);

        if ($ticket) {
            if ($ticket->status === 'Resolved') {
                return response()->json([
                    'status' => 'error',
                    'message' => __('Resolved tickets are read-only until reopened.')
                ]);
            }
            $validation = [
                'subject' => 'required|string|max:255',
            ];

            $validator = Validator::make($request->all(), $validation);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first('subject')
                ]);
            }
            $oldSubject = $ticket->subject;
            $ticket->subject = $request->subject;
            $ticket->save();
            $this->auditTicket($ticket, 'subject_changed', ['subject' => $oldSubject], ['subject' => $ticket->subject]);
            $data['status'] = 'success';
            $data['message'] = __('Ticket subject change successfully.');
            return response()->json($data);
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Ticket not found');
            return response()->json($data);
        }
    }

    public function readmessge($ticket_id)
    {

        $ticket = ticketVisibleQuery()->with('conversions')->find($ticket_id);
        if ($ticket) {
            $conversions = Conversion::where('ticket_id', $ticket_id)->get();
            foreach ($conversions as $conversion) {

                $conversion = Conversion::find($conversion->id);
                $conversion->is_read = 1;
                $conversion->update();
            }
            return true;
        } else {
            $response['status'] = 'error';
            $response['message'] = __('Ticket not found');
            return $response;
        }
    }

    // getMessge

    public function getMessage()
    {
        $cookie_val = json_decode($_COOKIE['ticket_user']);
        $ticket_id = $cookie_val->id;
        $settings = getCompanyAllSettings();
        $my_id = 'user';

        $ticket = Ticket::find($ticket_id);

        if ($ticket) {

            // Make read all unread message
            // Conversion::where(
            //     [
            //         'ticket_id' => $ticket_id,
            //         'sender' => $my_id,
            //     ]
            // )->update(['is_read' => 1]);
            Conversion::where([
                'ticket_id' => $ticket_id,
                'sender' => $my_id,
            ])->latest()->first()?->update(['is_read' => 0]);

            Conversion::where(
                [
                    'ticket_id' => $ticket_id,
                    'sender' => '1',
                ]
            )->update(['is_read' => 1]);


            // Get all message from selected user
            if ($ticket->is_assign == null) {
                $messages = Conversion::where(
                    function ($query) use ($ticket_id, $my_id) {
                        $query->where('ticket_id', $ticket_id)->where('sender', $my_id);
                    }
                )->oRwhere(
                        function ($query) use ($ticket_id, $my_id) {
                            $query->where('ticket_id', $ticket_id)->where('sender', '1');
                        }
                    )->get();
            } else {
                $messages = Conversion::where(function ($query) use ($ticket_id, $my_id) {
                    $query->where('ticket_id', $ticket_id)->where('sender', $my_id);
                })
                    ->orWhere(function ($query) use ($ticket_id, $ticket) {
                        $query->where('ticket_id', $ticket_id)->where('sender', $ticket->is_assign);
                    })
                    ->oRwhere(
                        function ($query) use ($ticket_id, $my_id) {
                            $query->where('ticket_id', $ticket_id)->where('sender', '1');
                        }
                    )
                    ->get();
            }


            return view('admin.chats.floating_message', ['messages' => $messages, 'settings' => $settings, 'ticket' => $ticket]);
        } else {
            return redirect()->back()->with('error', 'Ticket Not found!');
        }
    }

    public function sendFloatingMessage(Request $request)
    {

        $cookie_val = json_decode($_COOKIE['ticket_user']);

        $ticket_id = empty($_COOKIE['ticket_user']) ? 0 : $cookie_val->id;
        $message = $request->message;

        $ticket = Ticket::find($ticket_id);

        if ($ticket) {
            if ($message != null) {
                $conversion = new Conversion();
                $conversion->sender = 'user';
                $conversion->ticket_id = $ticket_id;
                $conversion->description = $message;
                $conversion->is_read = 0;
                $conversion->save();
            }

            if ($ticket) {
                $ticket->status = 'In Progress';
                $ticket->update();
            }
            $settings = getCompanyAllSettings();

            // pusher
            manageFrontToAdminPusher($conversion, $ticket);

            return true;
        }
    }

    public function ticketcustomfield($id)
    {
        if (Auth::user()->isAbleTo('custom field edit')) {
            $ticket = ticketVisibleQuery()->find($id);
            if ($ticket) {
                $customFields = CustomField::where('id', '>', '7')->get();
                return view('admin.customFields.conversationformBuilder', compact('ticket', 'customFields'));
            } else {
                return redirect()->back()->with('error', 'Ticket Not Found.');
            }
        } else {
            return response()->json(['error' => __('Permission Denied.')], 401);
        }
    }

    public function ticketcustomfieldUpdate(Request $request, $ticket_id)
    {
        $ticket = ticketVisibleQuery()->find($ticket_id);
        if ($ticket) {
            if ($ticket->status === 'Resolved') {
                return response()->json([
                    'status' => false,
                    'message' => __('Resolved tickets are read-only until reopened.')
                ]);
            }
            CustomField::saveData($ticket, $request->customField);
            $this->auditTicket($ticket, 'custom_field_updated', null, null, __('Ticket custom fields were updated.'));
            return response()->json([
                'status' => true,
                'message' => __('Customfield Updated Successfully.')
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => __('Ticket Not Found.')
            ]);
        }
    }

    public function escalate(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user->isStudioAdmin() || !$user->isAbleTo('ticket edit')) {
            return response()->json([
                'status' => 'error',
                'message' => __('Permission Denied.'),
            ], 403);
        }

        $ticket = ticketVisibleQuery()->find($id);
        if (!$ticket) {
            return response()->json([
                'status' => 'error',
                'message' => __('Ticket not found'),
            ], 404);
        }

        if ($ticket->status === 'Resolved') {
            return response()->json([
                'status' => 'error',
                'message' => __('Resolved tickets are read-only until reopened.'),
            ], 422);
        }

        $oldStatus = $ticket->status;
        $ticket->status = 'Escalated';
        $ticket->escalated_by_user_id = $user->id;
        $ticket->escalated_at = now();
        $ticket->escalation_note = $request->input('note');
        $ticket->save();

        $this->auditTicket(
            $ticket,
            'escalated',
            ['status' => $oldStatus],
            ['status' => $ticket->status, 'escalated_by_user_id' => $ticket->escalated_by_user_id],
            $ticket->escalation_note
        );

        $ticket = $ticket->fresh(['assignedManagers', 'assignedEmployees', 'getTicketCreatedBy', 'getAgentDetails', 'tenant']);
        $this->notificationCenter->notifyTicketEscalated($ticket, $user);
        $this->notificationCenter->notifyTicketStatusChanged($ticket, $oldStatus, $ticket->status, $user);

        return response()->json([
            'status' => 'success',
            'message' => __('Ticket escalated successfully.'),
        ]);
    }

    protected function auditTicket(Ticket $ticket, string $action, ?array $oldValue = null, ?array $newValue = null, ?string $note = null): void
    {
        TicketAudit::create([
            'ticket_id' => $ticket->id,
            'studio_id' => $ticket->studio_id,
            'action' => $action,
            'performed_by' => Auth::id(),
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'note' => $note,
        ]);
    }

    protected function resolveViewMode(Request $request): string
    {
        if ($request->routeIs('admin.ticket-history')) {
            return 'history';
        }

        return $request->get('view') === 'history' ? 'history' : 'active';
    }

    protected function conversationTicketBaseQuery(string $viewMode)
    {
        $query = ticketVisibleQuery();

        if ($viewMode === 'history') {
            return $query->where('status', 'Resolved');
        }

        return $query->where('status', '!=', 'Resolved');
    }
}
