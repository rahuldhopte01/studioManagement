<?php

namespace App\Http\Controllers;

use App\Models\NoticeBoard;
use App\Models\Studio;
use App\Services\NotificationCenterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class NoticeBoardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if (!$user->isAbleTo('notice-board manage')) {
            return redirect()->back()->with('error', 'Permission Denied.');
        }

        $noticeBoards = NoticeBoard::query()
            ->with('studios')
            ->when(
                !$user->isSuperAdmin(),
                fn ($query) => $query->whereHas('studios', fn ($studioQuery) => $studioQuery->where('studios.id', currentStudioId($user)))
            )
            ->orderByDesc('publish_date')
            ->latest('id')
            ->get();

        return view('admin.notice-board.index', compact('noticeBoards'));
    }

    public function create()
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() || !$user->isAbleTo('notice-board create')) {
            return redirect()->back()->with('error', 'Permission Denied.');
        }

        $studios = Studio::query()->orderBy('name')->get();

        return view('admin.notice-board.create', compact('studios'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() || !$user->isAbleTo('notice-board create')) {
            return redirect()->back()->with('error', 'Permission Denied.');
        }

        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'publish_date' => ['required', 'date'],
            'studio_ids' => ['required', 'array', 'min:1'],
            'studio_ids.*' => ['required', 'integer', 'exists:studios,id'],
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withInput()->with('error', $validator->getMessageBag()->first());
        }

        $noticeBoard = NoticeBoard::query()->create([
            'tenant_id' => currentTenantId(),
            'title' => $request->title,
            'description' => $request->description,
            'publish_date' => $request->publish_date,
            'created_by' => creatorId(),
        ]);

        $noticeBoard->studios()->sync($request->studio_ids);
        app(NotificationCenterService::class)->notifyNoticeBoardPublished($noticeBoard->fresh('studios'));

        return redirect()->route('admin.notice-board.index')->with('success', __('Notice created successfully.'));
    }

    public function edit(NoticeBoard $noticeBoard)
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() || !$user->isAbleTo('notice-board edit')) {
            return redirect()->back()->with('error', 'Permission Denied.');
        }

        $noticeBoard->load('studios');
        $studios = Studio::query()->orderBy('name')->get();

        return view('admin.notice-board.edit', compact('noticeBoard', 'studios'));
    }

    public function update(Request $request, NoticeBoard $noticeBoard)
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() || !$user->isAbleTo('notice-board edit')) {
            return redirect()->back()->with('error', 'Permission Denied.');
        }

        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'publish_date' => ['required', 'date'],
            'studio_ids' => ['required', 'array', 'min:1'],
            'studio_ids.*' => ['required', 'integer', 'exists:studios,id'],
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withInput()->with('error', $validator->getMessageBag()->first());
        }

        $noticeBoard->update([
            'title' => $request->title,
            'description' => $request->description,
            'publish_date' => $request->publish_date,
        ]);

        $noticeBoard->studios()->sync($request->studio_ids);
        app(NotificationCenterService::class)->notifyNoticeBoardPublished($noticeBoard->fresh('studios'));

        return redirect()->route('admin.notice-board.index')->with('success', __('Notice updated successfully.'));
    }

    public function destroy(NoticeBoard $noticeBoard)
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() || !$user->isAbleTo('notice-board delete')) {
            return redirect()->back()->with('error', 'Permission Denied.');
        }

        $noticeBoard->delete();

        return redirect()->route('admin.notice-board.index')->with('success', __('Notice deleted successfully.'));
    }
}
