<?php

namespace App\Http\Controllers;

use App\Events\CreateTicket;
use App\Events\DestroyTicket;
use App\Events\UpdateTicket;
use App\Models\Category;
use App\Models\CustomField;
use App\Mail\SendCloseTicket;
use App\Mail\SendTicket;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Utility;
use App\Models\UserCatgory;
use App\Services\TicketAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use App\Exports\TicketsExport;
use App\Models\Conversion;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\Priority;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Exception;

class TicketController extends Controller
{

    public function __construct()
    {
        $this->middleware('2fa');
    }

    public function create()
    {
        if (Auth::user()->isAbleTo('ticket create')) {
            $isEmployeeCreateMode = Auth::user()->isEmployee();
            $customFields = CustomField::where('id', '>', '7')->get();
            $categories = applyStudioScope(Category::where('created_by', creatorId()))->get();
            $categoryTree = buildCategoryTree($categories);
            $priorities = applyStudioScope(Priority::where('created_by', creatorId()))->get();
            $settings = getCompanyAllSettings();
            $users = Auth::user()->isSuperAdmin()
                ? User::where('tenant_id', currentTenantId())->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])->get()
                : getStudioAdminsQuery()->get();
            $ticket = null;
            return view('admin.tickets.create', compact('categories', 'customFields', 'priorities', 'settings', 'categoryTree', 'ticket', 'users', 'isEmployeeCreateMode'));
        } else {
            return redirect()->back()->with('error', 'Permission Denied.');
        }
    }
    public function store(Request $request)
    {
        if (Auth::user()->isAbleTo('ticket create')) {
            $isEmployeeCreateMode = Auth::user()->isEmployee();
            $validation = [
                'category' => 'required',
                'subject' => 'required|string|max:255',
                'description' => 'required',
                'priority' => 'required',
            ];

            if ($isEmployeeCreateMode) {
                $validation['attachments.*'] = 'nullable|file|mimes:zip,rar,jpeg,jpg,png,gif,svg,pdf,txt,doc,docx,application/octet-stream,audio/mpeg,mpga,mp3,wav|max:204800';
            } else {
                $validation['name'] = 'required|string|max:255';
                $validation['email'] = 'required|string|email|max:255';
                $validation['status'] = 'required|string|max:100';
                $validation['agent'] = 'required';
            }

            $this->validate($request, $validation);

            $ticket = new Ticket();
            $user = Auth::user();

            if ($isEmployeeCreateMode) {
                $studioId = currentStudioId($user);
                $category = Category::query()
                    ->where('created_by', creatorId())
                    ->where('studio_id', $studioId)
                    ->find($request->category);
                $priority = Priority::query()
                    ->where('created_by', creatorId())
                    ->where('studio_id', $studioId)
                    ->find($request->priority);

                if (!$category || !$priority) {
                    return redirect()->back()->with('error', __('Invalid branch selection.'))->withInput();
                }

                $assignedUser = getDefaultStudioAdmin($studioId);

                if (!$assignedUser) {
                    return redirect()->back()->with('error', __('No studio admin is available for this branch.'))->withInput();
                }

                $ticket->name = $user->name;
                $ticket->email = $user->email;
                $ticket->status = 'New Ticket';
                $ticket->type = 'EmployeeInternal';
                $ticket->is_ticket_assign_to_agent = 'Assigned';
                $ticket->created_by = $user->id;
                $ticket->studio_id = $studioId;
                $ticket->tenant_id = $user->tenant_id ?: currentTenantId($user);
                $ticket->is_assign = $assignedUser->id;
                $ticket->priority = $priority->id;
            } else {
                $category = Category::find($request->category);
                $studioId = $category?->studio_id ?: currentStudioId();
                $assignedUser = User::where('id', $request->agent)
                    ->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])
                    ->where('studio_id', $studioId)
                    ->first();

                $ticket->name = $request->name;
                $ticket->email = $request->email;
                $ticket->is_assign = $assignedUser?->id;
                $ticket->priority = $request->priority;
                $ticket->status = $request->status;
                $ticket->type = 'AdminSide';
                $ticket->is_ticket_assign_to_agent = $assignedUser ? 'Assigned' : 'Unassigned';
                $ticket->created_by = Auth::check() ? Auth::user()->id : creatorId();
                $ticket->studio_id = $studioId;
                $ticket->tenant_id = currentTenantId();
            }

            $ticket->ticket_id = time();
            $ticket->category_id = $request->category;
            $ticket->subject = $request->subject;
            $ticket->description = $request->description;
            $data = [];

            if ($request->hasfile('attachments')) {
                $errors = [];
                foreach ($request->file('attachments') as $filekey => $file) {
                    $filenameWithExt = $file->getClientOriginalName();
                    $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
                    $extension = $file->getClientOriginalExtension();
                    $fileNameToStore = $filename . '_' . time() . '.' . $extension;
                    $dir = ('tickets/' . $ticket->ticket_id);
                    $path = multipleFileUpload($file, 'attachments', $fileNameToStore, $dir);
                    if ($path['flag'] == 1) {
                        $data[] = $path['url'];
                    } elseif ($path['flag'] == 0) {
                        $errors = __($path['msg']);
                        return redirect()->back()->with('error', __($errors));
                    }
                }
            }
            $ticket->attachments = json_encode($data);
            $ticket->save();
            app(TicketAssignmentService::class)->ensurePrimaryManagerAssignment($ticket);

            // Find the Agents based on selected Category.
            // $agent = getRandomAgent($request->category);
            // $ticket->is_assign = $agent->id;
            // $ticket->save();

            CustomField::saveData($ticket, $request->customField);

            $settings = getCompanyAllSettings();

            event(new CreateTicket($ticket, $request));

            $error_msg = '';
            // Send Ticket Email To The Agent , Customer & Admin
            sendTicketEmail('Send Mail To Agent', $settings, $ticket, $request, $error_msg);
            sendTicketEmail('Send Mail To Customer', $settings, $ticket, $request, $error_msg);
            sendTicketEmail('Send Mail To Admin', $settings, $ticket, $request, $error_msg);

            if (isset($error_msg)) {
                Session::put('smtp_error', '<br><span class="text-danger ml-2">' . $error_msg . '</span>');
            }

            Session::put('ticket_id', ' <a class="text text-primary" target="_blank" href="' . route('home.view', encrypt($ticket->ticket_id)) . '"><b>' . __('Your unique ticket link is this.') . '</b></a>');
            return redirect()->route('admin.new.chat')->with('success', __('Ticket created successfully'));
        } else {
            return redirect()->back()->with('error', 'Permission Denied');
        }
    }


    public function destroy($id)
    {
        if (Auth::user()->isAbleTo('ticket delete')) {
            try {
                $id = decrypt($id);
            } catch (Exception $e) {
                return redirect()->back()->with('error', __($e->getMessage()));
            }
            $ticket = ticketVisibleQuery()->with('conversions')->where('ticket_id', $id)->first();
            if ($ticket) {
                event(new DestroyTicket($ticket));
                $ticketImageDirectory = ('uploads/tickets/' . $ticket->ticket_id);
                if (checkFile($ticketImageDirectory)) {
                    File::deleteDirectory($ticketImageDirectory);
                }
                if ($ticket->conversions->isNotEmpty()) {
                    $ticket->conversions->each(function ($conversion) {
                        $conversion->delete();
                    });
                }
                $ticket->delete();

                return redirect()->back()->with('success', __('Ticket deleted successfully'));
            } else {
                return redirect()->back()->with('error', 'Ticket Not Found.');
            }
        } else {
            return redirect()->back()->with('error', 'Permission Denied.');
        }
    }

    public function attachmentDestroy($ticket_id, $id)
    {
        if (Auth::user()->isAbleTo('ticket edit')) {
            $ticket = ticketVisibleQuery()->find($ticket_id);
            if (!$ticket) {
                return redirect()->back()->with('error', __('Ticket Not Found.'));
            }
            $attachments = json_decode($ticket->attachments);
            if (isset($attachments[$id])) {
                if (asset(Storage::exists('tickets/' . $ticket->ticket_id . "/" . $attachments[$id]))) {
                    asset(Storage::delete('tickets/' . $ticket->ticket_id . "/" . $attachments[$id]));
                }
                unset($attachments[$id]);
                $ticket->attachments = json_encode(array_values($attachments));
                $ticket->save();

                return redirect()->back()->with('success', __('Attachment deleted successfully'));
            } else {
                return redirect()->back()->with('error', __('Attachment is missing'));
            }
        } else {
            return redirect()->back()->with('error', 'Permission Denied.');
        }
    }

    public function export()
    {

        if (Auth::user()->isAbleTo('ticket export')) {
            $name = 'Tickets' . date('Y-m-d i:h:s');
            $data = Excel::download(new TicketsExport(), $name . '.csv');
            return $data;
        } else {
            return redirect()->back()->with('error', 'Permission Denied.');
        }
    }
}
