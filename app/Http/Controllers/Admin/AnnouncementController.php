<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AnnouncementMail;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $historyOnly = $request->boolean('history');
        $query = Announcement::query()
            ->with(['creator:id,name,email', 'recipient:id,name,email,phone,role,profile_photo_path'])
            ->latest();

        if ($historyOnly) {
            $query->where('status', 'sent');
        }

        $announcements = $query->paginate(10)->withQueryString();

        return $this->renderShell($request, $historyOnly ? 'delivery_history' : 'all_announcements', [
            'announcements' => $announcements,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->renderCreate($request);
    }

    public function copy(Request $request, Announcement $announcement): View
    {
        abort_if($announcement->trashed(), 404);

        return $this->renderCreate($request, $announcement);
    }

    public function continue(Request $request, Announcement $announcement): View
    {
        abort_if($announcement->trashed() || $announcement->status !== 'draft', 404);

        return $this->renderCreate($request, null, $announcement);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'announcements' => ['required', 'array', 'min:1'],
            'announcements.*.title' => ['nullable', 'string', 'max:255'],
            'announcements.*.message' => ['nullable', 'string', 'max:10000'],
            'announcements.*.audience' => ['nullable', 'in:everyone,admins,travelers,agencies,specific'],
            'announcements.*.recipient_id' => ['nullable', 'integer', 'exists:users,id'],
            'action' => ['nullable', 'in:draft,send'],
            'section_action' => ['nullable', 'string'],
            'draft_id' => ['nullable', 'integer', 'exists:announcements,id'],
        ]);

        $selectedIndex = null;
        $selectedStatus = null;

        if (! empty($validated['section_action'])) {
            [$selectedIndex, $selectedStatus] = array_pad(explode(':', $validated['section_action'], 2), 2, null);
            $selectedIndex = ctype_digit((string) $selectedIndex) ? (int) $selectedIndex : null;
            abort_unless($selectedIndex !== null && in_array($selectedStatus, ['draft', 'send'], true), 422);
        } else {
            abort_unless(isset($validated['action']), 422);
            $selectedStatus = $validated['action'];
        }

        $indexes = $selectedIndex !== null
            ? [$selectedIndex]
            : array_keys($validated['announcements']);

        foreach ($indexes as $index) {
            $announcementData = $validated['announcements'][$index] ?? null;
            if (! $announcementData) {
                abort(422);
            }

            if (empty($announcementData['title']) || empty($announcementData['message'])) {
                return back()
                    ->withInput()
                    ->withErrors([
                        "announcements.$index.title" => 'A title and message are required for every announcement.',
                    ]);
            }

            if (($announcementData['audience'] ?? 'everyone') === 'specific' && empty($announcementData['recipient_id'])) {
                return back()
                    ->withInput()
                    ->withErrors(["announcements.$index.recipient_id" => 'Choose a recipient for this announcement.']);
            }
        }

        DB::transaction(function () use ($request, $validated, $indexes, $selectedStatus): void {
            foreach ($indexes as $index) {
                $announcementData = $validated['announcements'][$index];
                $recipients = $this->recipientsForAudience(
                    $announcementData['audience'] ?? 'everyone',
                    isset($announcementData['recipient_id']) ? (int) $announcementData['recipient_id'] : null,
                );

                $status = $selectedStatus === 'send' ? 'sent' : 'draft';
                $attributes = [
                    'created_by' => $request->user()->id,
                    'recipient_id' => ($announcementData['audience'] ?? 'everyone') === 'specific'
                        ? (int) $announcementData['recipient_id']
                        : null,
                    'title' => $announcementData['title'],
                    'message' => $announcementData['message'],
                    'audience' => $announcementData['audience'] ?? 'everyone',
                    'status' => $status,
                    'recipient_count' => $status === 'sent' ? $recipients->count() : 0,
                    'sent_at' => $status === 'sent' ? now() : null,
                ];

                $continuingDraft = isset($validated['draft_id']) && $index === 0
                    ? Announcement::query()->whereKey((int) $validated['draft_id'])->where('status', 'draft')->first()
                    : null;

                $announcement = $continuingDraft
                    ? tap($continuingDraft)->update($attributes)
                    : Announcement::create($attributes);

                if ($status === 'sent') {
                    foreach ($recipients as $recipient) {
                        Mail::to($recipient->email)->send(
                            new AnnouncementMail($announcement->title, $announcement->message),
                        );
                    }
                }
            }
        });

        $message = $selectedStatus === 'send'
            ? ($selectedIndex !== null ? 'Announcement sent successfully.' : 'Announcements sent successfully.')
            : ($selectedIndex !== null ? 'Announcement saved as draft.' : 'Announcements saved as drafts.');

        return redirect()
            ->route('admin.announcements.index', ['lang' => app()->getLocale()])
            ->with('success', $message);
    }

    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Announcement deleted.');
    }

    private function renderCreate(Request $request, ?Announcement $copy = null, ?Announcement $draft = null): View
    {
        $users = User::query()
            ->whereNull('deleted_at')
            ->with(['agency.countries', 'agency.services'])
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'email',
                'email_verified_at',
                'phone',
                'role',
                'profile_photo_path',
                'google_id',
                'admin_session_version',
                'created_at',
                'updated_at',
            ]);

        $copiedSections = $copy ? [[
            'title' => $copy->title,
            'message' => $copy->message,
            'audience' => $copy->audience,
            'recipient_id' => $copy->recipient_id,
        ]] : null;

        $initialSections = $draft ? [[
            'title' => $draft->title,
            'message' => $draft->message,
            'audience' => $draft->audience,
            'recipient_id' => $draft->recipient_id,
        ]] : $copiedSections;

        return $this->renderShell($request, 'create_announcement', [
            'users' => $users,
            'copiedSections' => $initialSections,
            'continuingDraftId' => $draft?->id,
        ]);
    }

    private function recipientsForAudience(string $audience, ?int $recipientId)
    {
        $query = User::query()->whereNull('deleted_at');

        return match ($audience) {
            'admins' => $query->where('role', 'admin')->get(['id', 'email']),
            'travelers' => $query->where('role', 'traveler')->get(['id', 'email']),
            'agencies' => $query->where('role', 'agency_owner')->get(['id', 'email']),
            'specific' => $query->whereKey($recipientId)->get(['id', 'email']),
            default => $query->get(['id', 'email']),
        };
    }

    private function renderShell(Request $request, string $page, array $data): View
    {
        $sections = config('admin_dashboard.sections');
        $section = 'communication';
        $group = 'announcements';
        $sectionTitle = __('messages.admin_nav.sections.communication');
        $pageTitle = __('messages.admin_nav.pages.'.$page);

        $navigationSearchItems = [];
        foreach ($sections as $sectionKey => $sectionData) {
            $navigationSearchItems[] = [
                'label' => __('messages.admin_nav.sections.'.$sectionKey),
                'url' => $sectionKey === 'main'
                    ? route('admin.dashboard', ['lang' => app()->getLocale()])
                    : route('admin.dashboard.section', ['section' => $sectionKey, 'lang' => app()->getLocale()]),
            ];

            foreach ($sectionData['groups'] as $sectionGroup) {
                foreach ($sectionGroup['pages'] ?? [$sectionGroup['page']] as $pageName) {
                    $navigationSearchItems[] = [
                        'label' => __('messages.admin_nav.pages.'.$pageName),
                        'url' => route('admin.dashboard.page', ['page' => $pageName, 'lang' => app()->getLocale()]),
                    ];
                }
            }
        }

        return view('admin.announcements.'.($page === 'create_announcement' ? 'create' : 'index'), array_merge([
            'admin' => $request->user(),
            'sections' => $sections,
            'activeSection' => $section,
            'activePage' => $page,
            'activeModule' => $group,
            'sectionTitle' => $sectionTitle,
            'pageTitle' => $pageTitle,
            'breadcrumbs' => ['Communication', 'Announcements', $pageTitle],
            'navigationSearchItems' => $navigationSearchItems,
        ], $data));
    }
}
