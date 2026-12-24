<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AnnouncementMail;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request, AdminDashboardController $dashboard): View
    {
        $historyOnly = $request->boolean('history');
        $query = Announcement::query()
            ->with([
                'creator:id,name,email',
                'recipient:id,name,email',
                'recipients:id,name,email',
            ])
            ->latest();

        if ($historyOnly) {
            $query->where('status', 'sent');
        }

        $announcements = $query->paginate(10)->withQueryString();

        return $dashboard->renderAnnouncementsModule(
            $request,
            $historyOnly ? 'delivery_history' : 'all_announcements',
            'index',
            ['announcements' => $announcements],
        );
    }

    public function create(Request $request, AdminDashboardController $dashboard): View
    {
        return $this->renderCreate($request, $dashboard);
    }

    public function copy(
        Request $request,
        Announcement $announcement,
        AdminDashboardController $dashboard,
    ): View {
        abort_if($announcement->trashed(), 404);

        return $this->renderCreate($request, $dashboard, $announcement);
    }

    public function continue(
        Request $request,
        Announcement $announcement,
        AdminDashboardController $dashboard,
    ): View {
        abort_if($announcement->trashed() || $announcement->status !== 'draft', 404);

        return $this->renderCreate($request, $dashboard, null, $announcement);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'announcements' => ['required', 'array', 'min:1'],
            'announcements.*.title' => ['nullable', 'string', 'max:255'],
            'announcements.*.message' => ['nullable', 'string', 'max:10000'],
            'announcements.*.audience' => ['nullable', 'in:everyone,admins,travelers,agencies,specific'],
            'announcements.*.recipient_ids' => ['nullable', 'array'],
            'announcements.*.recipient_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->whereNull('deleted_at'),
            ],
            'announcements.*.recipient_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->whereNull('deleted_at'),
            ],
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

            $recipientIds = array_map('intval', $announcementData['recipient_ids'] ?? []);
            if (isset($announcementData['recipient_id'])) {
                $recipientIds[] = (int) $announcementData['recipient_id'];
            }

            if (($announcementData['audience'] ?? 'everyone') === 'specific' && $recipientIds === []) {
                return back()
                    ->withInput()
                    ->withErrors(["announcements.$index.recipient_ids" => 'Choose at least one recipient for this announcement.']);
            }
        }

        DB::transaction(function () use ($request, $validated, $indexes, $selectedStatus): void {
            foreach ($indexes as $index) {
                $announcementData = $validated['announcements'][$index];
                $audience = $announcementData['audience'] ?? 'everyone';
                $recipientIds = $audience === 'specific'
                    ? array_values(array_unique(array_map('intval', $announcementData['recipient_ids'] ?? [])))
                    : [];
                if ($audience === 'specific' && isset($announcementData['recipient_id'])) {
                    $recipientIds[] = (int) $announcementData['recipient_id'];
                    $recipientIds = array_values(array_unique($recipientIds));
                }
                $recipients = $this->recipientsForAudience(
                    $audience,
                    $recipientIds,
                );

                $status = $selectedStatus === 'send' ? 'sent' : 'draft';
                $attributes = [
                    'created_by' => $request->user()->id,
                    'recipient_id' => $recipientIds[0] ?? null,
                    'title' => $announcementData['title'],
                    'message' => $announcementData['message'],
                    'audience' => $audience,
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

                $announcement->recipients()->sync($recipientIds);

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

    private function renderCreate(
        Request $request,
        AdminDashboardController $dashboard,
        ?Announcement $copy = null,
        ?Announcement $draft = null,
    ): View {
        $users = User::query()
            ->whereNull('deleted_at')
            ->with([
                'agency:id,user_id,company_name,description,verification_status,trust_score,phone,email,website',
                'agency.countries:id,name',
                'agency.services:id,name',
            ])
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'email',
                'phone',
                'role',
                'profile_photo_path',
            ]);

        $announcement = $draft ?? $copy;
        $announcement?->loadMissing('recipients:id,name,email');
        $recipientIds = $announcement?->recipients->modelKeys() ?? [];
        if ($recipientIds === [] && $announcement?->recipient_id !== null) {
            $recipientIds = [(int) $announcement->recipient_id];
        }

        $initialSections = $announcement ? [[
            'title' => $announcement->title,
            'message' => $announcement->message,
            'audience' => $announcement->audience,
            'recipient_ids' => $recipientIds,
        ]] : null;

        return $dashboard->renderAnnouncementsModule(
            $request,
            'create_announcement',
            'create',
            [
                'users' => $users,
                'initialSections' => $initialSections,
                'continuingDraftId' => $draft?->id,
            ],
        );
    }

    /**
     * @param  array<int, int>  $recipientIds
     * @return EloquentCollection<int, User>
     */
    private function recipientsForAudience(string $audience, array $recipientIds): EloquentCollection
    {
        $query = User::query()->whereNull('deleted_at');

        return match ($audience) {
            'admins' => $query->where('role', 'admin')->get(['id', 'email']),
            'travelers' => $query->where('role', 'traveler')->get(['id', 'email']),
            'agencies' => $query->where('role', 'agency_owner')->get(['id', 'email']),
            'specific' => $query->whereKey($recipientIds)->get(['id', 'email']),
            default => $query->get(['id', 'email']),
        };
    }
}
