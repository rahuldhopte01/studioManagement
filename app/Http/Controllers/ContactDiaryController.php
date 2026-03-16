<?php

namespace App\Http\Controllers;

use App\Models\ContactDiary;
use App\Models\Studio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ContactDiaryController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if (!$user->isAbleTo('contact-diary manage')) {
            return redirect()->back()->with('error', 'Permission Denied.');
        }

        $contactDiaries = ContactDiary::query()
            ->with('studios')
            ->when(
                !$user->isSuperAdmin(),
                fn ($query) => $query->whereHas('studios', fn ($studioQuery) => $studioQuery->where('studios.id', currentStudioId($user)))
            )
            ->latest()
            ->get();

        return view('admin.contact-diary.index', compact('contactDiaries'));
    }

    public function create()
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() || !$user->isAbleTo('contact-diary create')) {
            return redirect()->back()->with('error', 'Permission Denied.');
        }

        $studios = Studio::query()->orderBy('name')->get();

        return view('admin.contact-diary.create', compact('studios'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() || !$user->isAbleTo('contact-diary create')) {
            return redirect()->back()->with('error', 'Permission Denied.');
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'subject' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'studio_ids' => ['required', 'array', 'min:1'],
            'studio_ids.*' => ['required', 'integer', 'exists:studios,id'],
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withInput()->with('error', $validator->getMessageBag()->first());
        }

        $contactDiary = ContactDiary::query()->create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'subject' => $request->subject,
            'notes' => $request->notes,
            'created_by' => creatorId(),
        ]);

        $contactDiary->studios()->sync($request->studio_ids);

        return redirect()->route('admin.contact-diary.index')->with('success', __('Contact created successfully.'));
    }

    public function edit(ContactDiary $contactDiary)
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() || !$user->isAbleTo('contact-diary edit')) {
            return redirect()->back()->with('error', 'Permission Denied.');
        }

        $contactDiary->load('studios');
        $studios = Studio::query()->orderBy('name')->get();

        return view('admin.contact-diary.edit', compact('contactDiary', 'studios'));
    }

    public function update(Request $request, ContactDiary $contactDiary)
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() || !$user->isAbleTo('contact-diary edit')) {
            return redirect()->back()->with('error', 'Permission Denied.');
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'subject' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'studio_ids' => ['required', 'array', 'min:1'],
            'studio_ids.*' => ['required', 'integer', 'exists:studios,id'],
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withInput()->with('error', $validator->getMessageBag()->first());
        }

        $contactDiary->update([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'subject' => $request->subject,
            'notes' => $request->notes,
        ]);

        $contactDiary->studios()->sync($request->studio_ids);

        return redirect()->route('admin.contact-diary.index')->with('success', __('Contact updated successfully.'));
    }

    public function destroy(ContactDiary $contactDiary)
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() || !$user->isAbleTo('contact-diary delete')) {
            return redirect()->back()->with('error', 'Permission Denied.');
        }

        $contactDiary->delete();

        return redirect()->route('admin.contact-diary.index')->with('success', __('Contact deleted successfully.'));
    }
}
