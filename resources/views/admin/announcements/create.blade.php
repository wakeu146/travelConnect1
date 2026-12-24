@extends('admin.layouts.dashboard')

@section('title', $pageTitle.' | '.__('messages.admin_dashboard'))

@section('dashboard-content')
    <div class="mx-auto grid w-full max-w-6xl gap-6">
        <header class="grid gap-4">
            <nav aria-label="{{ __('messages.admin_nav.breadcrumb') }}">
                <ol class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                    @foreach ($breadcrumbs as $breadcrumb)
                        @if (! $loop->first)<li aria-hidden="true"><x-admin.icon name="chevron_right" class="h-3.5 w-3.5 admin-muted" /></li>@endif
                        <li @if ($loop->last) aria-current="page" class="admin-heading" @else class="admin-muted" @endif>{{ $breadcrumb }}</li>
                    @endforeach
                </ol>
            </nav>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="grid gap-2">
                    <p class="text-xs font-bold uppercase tracking-[.16em] admin-accent">Communication</p>
                    <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl admin-heading">Create Announcement</h1>
                </div>
                <button type="button" data-add-announcement class="admin-primary-action inline-flex min-h-11 items-center gap-2 px-4 text-sm font-bold">
                    <x-admin.icon name="plus" class="h-4.5 w-4.5" />
                    Add announcement
                </button>
            </div>
        </header>

        @if ($errors->any())
            <div class="border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('admin.announcements.store', ['lang' => app()->getLocale()]) }}" method="POST" class="grid gap-6" data-announcement-form>
            @csrf
            @if ($continuingDraftId)
                <input type="hidden" name="draft_id" value="{{ $continuingDraftId }}">
            @endif
            <div class="grid gap-5" data-announcement-sections>
                @php($initialSection = $initialSections[0] ?? [
                    'title' => old('announcements.0.title', ''),
                    'message' => old('announcements.0.message', ''),
                    'audience' => old('announcements.0.audience', 'everyone'),
                    'recipient_ids' => old('announcements.0.recipient_ids', []),
                ])
                @php($selectedRecipientIds = array_map('strval', (array) old('announcements.0.recipient_ids', $initialSection['recipient_ids'] ?? [])))

                <section class="admin-announcement-section grid gap-5 border p-4 sm:p-6" data-announcement-section>
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center admin-active-bg admin-accent" data-announcement-number>1</span>
                            <div>
                                <p class="text-sm font-bold admin-heading">Announcement <span data-announcement-number-label>1</span></p>
                                <p class="mt-0.5 text-xs admin-muted">Compose and choose the recipients</p>
                            </div>
                        </div>
                        <button type="button" data-remove-announcement class="admin-trash-button hidden h-9 w-9 items-center justify-center" aria-label="Delete announcement">
                            <x-admin.icon name="trash" class="h-4 w-4" />
                        </button>
                    </div>

                    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_18rem]">
                        <div class="grid content-start gap-5">
                            <div class="grid gap-2">
                                <label class="text-sm font-bold admin-heading" for="title-0">Announcement title</label>
                                <input id="title-0" type="text" name="announcements[0][title]" value="{{ $initialSection['title'] }}" maxlength="255" placeholder="Write a clear, concise title" class="admin-input h-12 w-full border px-4 text-sm">
                            </div>
                            <div class="grid gap-2">
                                <label class="text-sm font-bold admin-heading" for="message-0">Message</label>
                                <textarea id="message-0" name="announcements[0][message]" rows="8" maxlength="10000" placeholder="Write the announcement..." class="admin-input w-full resize-y border px-4 py-3 text-sm leading-6">{{ $initialSection['message'] }}</textarea>
                                <p class="text-xs admin-muted">This message will be sent professionally to the selected recipients.</p>
                            </div>
                        </div>

                        <fieldset class="grid content-start gap-3">
                            <legend class="mb-1 text-sm font-bold admin-heading">Send to</legend>
                            <input type="hidden" name="announcements[0][audience]" value="{{ $initialSection['audience'] }}" data-audience-input>
                            @foreach ([
                                'everyone' => ['Everyone', 'All platform users', 'users'],
                                'admins' => ['Admins', 'All administrators', 'shield'],
                                'travelers' => ['Travelers', 'Traveler accounts', 'user'],
                                'agencies' => ['Agencies', 'Agency owners', 'building'],
                                'specific' => ['Specific users', 'Choose one or more accounts', 'user_plus'],
                            ] as $value => [$label, $description, $icon])
                                <button type="button" class="admin-audience-option flex w-full cursor-pointer items-center gap-3 border p-3 text-left" data-audience-option data-audience="{{ $value }}" @class(['is-selected' => $initialSection['audience'] === $value])>
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center admin-active-bg admin-accent"><x-admin.icon :name="$icon" class="h-4.5 w-4.5" /></span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-bold admin-heading">{{ $label }}</span>
                                        <span class="block text-xs admin-muted">{{ $description }}</span>
                                    </span>
                                </button>
                            @endforeach
                        </fieldset>
                    </div>

                    <div class="hidden grid gap-3 border-t pt-5 admin-border" data-specific-recipient>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-bold admin-heading">Select specific users</p>
                                <p class="mt-1 text-xs admin-muted">{{ $users->count() }} active users available</p>
                            </div>
                            <input type="search" placeholder="Search name or email" class="admin-input h-10 w-full max-w-xs border px-3 text-sm" data-recipient-search>
                        </div>
                        <p class="text-xs font-semibold admin-muted" aria-live="polite" data-selected-recipient-count>{{ count($selectedRecipientIds) }} selected</p>
                        <div class="grid max-h-72 gap-2 overflow-y-auto pr-1 sm:grid-cols-2" data-recipient-list>
                            @foreach ($users as $user)
                                <div class="admin-recipient-card grid grid-cols-[auto_2.5rem_minmax(0,1fr)] items-center gap-3 border p-3" data-recipient-card data-recipient-id="{{ $user->id }}" data-search-text="{{ strtolower($user->name.' '.$user->email.' '.str_replace('_', ' ', $user->role->value)) }}">
                                    <input type="checkbox" name="announcements[0][recipient_ids][]" value="{{ $user->id }}" class="h-4 w-4 accent-[var(--admin-accent)]" aria-label="Select {{ $user->name }}" data-recipient-input @checked(in_array((string) $user->id, $selectedRecipientIds, true))>
                                    <span class="flex h-10 w-10 items-center justify-center admin-avatar text-sm font-bold">{{ mb_substr($user->name, 0, 1) }}</span>
                                    <div class="min-w-0">
                                        <span class="block truncate text-sm font-bold admin-heading">{{ $user->name }}</span>
                                        <span class="block truncate text-xs admin-muted">{{ $user->email }}</span>
                                        <span class="mt-1 block text-[11px] font-semibold admin-accent">{{ ucwords(str_replace('_', ' ', $user->role->value)) }}@if($user->phone) · {{ $user->phone }}@endif</span>
                                    </div>
                                    <button type="button" class="admin-secondary-action col-start-3 inline-flex min-h-8 items-center border px-2.5 text-xs font-bold" data-open-user-modal="user-modal-{{ $user->id }}">
                                        View details
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t pt-4 admin-border">
                        <button type="submit" name="section_action" value="0:draft" class="admin-secondary-action inline-flex min-h-10 items-center border px-4 text-sm font-bold" data-section-action="draft">Save this announcement</button>
                        <button type="submit" name="section_action" value="0:send" class="admin-primary-action inline-flex min-h-10 items-center gap-2 px-4 text-sm font-bold" data-section-action="send">
                            <x-admin.icon name="send" class="h-4 w-4" />
                            Send this announcement
                        </button>
                    </div>
                </section>
            </div>

            <div class="sticky bottom-20 z-20 flex flex-wrap items-center justify-end gap-3 border-t pt-4 admin-border sm:bottom-20">
                <button type="submit" name="action" value="draft" class="admin-secondary-action inline-flex min-h-11 items-center border px-5 text-sm font-bold">Save all as drafts</button>
                <button type="submit" name="action" value="send" class="admin-primary-action inline-flex min-h-11 items-center gap-2 px-5 text-sm font-bold">
                    <x-admin.icon name="send" class="h-4 w-4" />
                    Send all announcements
                </button>
            </div>
        </form>
    </div>

    @foreach ($users as $user)
        <div id="user-modal-{{ $user->id }}" class="admin-modal-backdrop fixed inset-0 z-[100] hidden items-end justify-center p-0 sm:items-center sm:p-6" role="dialog" aria-modal="true" aria-labelledby="user-modal-title-{{ $user->id }}" data-user-modal>
            <button type="button" class="absolute inset-0 cursor-default" data-close-user-modal aria-label="Close user details"></button>
            <section class="relative z-10 flex h-[100dvh] w-full max-w-4xl flex-col border shadow-xl admin-modal sm:h-[min(820px,calc(100dvh-3rem))]" data-modal-panel>
                <header class="flex shrink-0 items-center justify-between gap-4 border-b px-5 py-4 sm:px-7">
                    <div class="flex min-w-0 items-center gap-3">
                        @if ($user->profile_photo_path)
                            <img src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="{{ $user->name }}" class="h-12 w-12 shrink-0 object-cover" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden')">
                            <span class="hidden h-12 w-12 shrink-0 items-center justify-center admin-avatar text-base font-bold">{{ mb_substr($user->name, 0, 1) }}</span>
                        @else
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center admin-avatar text-base font-bold">{{ mb_substr($user->name, 0, 1) }}</span>
                        @endif
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-[.12em] admin-accent">User details</p>
                            <h2 id="user-modal-title-{{ $user->id }}" class="truncate text-lg font-extrabold admin-heading">{{ $user->name }}</h2>
                        </div>
                    </div>
                    <button type="button" class="admin-icon-button flex h-9 w-9 shrink-0 items-center justify-center" data-close-user-modal aria-label="Close user details">
                        <x-admin.icon name="close" class="h-4 w-4" />
                    </button>
                </header>
                <div class="grid min-h-0 flex-1 gap-5 overflow-y-auto overscroll-contain p-5 sm:p-7" data-modal-scroll>
                    <section class="grid gap-3">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-sm font-extrabold admin-heading">Contact details</h3>
                        </div>
                        <dl class="grid gap-3 text-sm sm:grid-cols-2">
                            <div class="grid min-h-20 content-start gap-1 border p-3 admin-modal-field">
                                <dt class="text-[11px] font-bold uppercase tracking-[.08em] admin-muted">Email</dt>
                                <dd class="break-words font-semibold admin-heading">{{ $user->email }}</dd>
                            </div>
                            <div class="grid min-h-20 content-start gap-1 border p-3 admin-modal-field">
                                <dt class="text-[11px] font-bold uppercase tracking-[.08em] admin-muted">Phone</dt>
                                <dd class="break-words font-semibold admin-heading">{{ $user->phone ?: 'Not provided' }}</dd>
                            </div>
                        </dl>
                    </section>

                    @if ($user->agency)
                        <section class="grid gap-3">
                            <h3 class="text-sm font-extrabold admin-heading">Agency profile</h3>
                            <dl class="grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                                <div class="grid min-h-20 content-start gap-1 border p-3 admin-modal-field">
                                    <dt class="text-[11px] font-bold uppercase tracking-[.08em] admin-muted">Agency name</dt>
                                    <dd class="break-words font-semibold admin-heading">{{ $user->agency->company_name }}</dd>
                                </div>
                                <div class="grid min-h-20 content-start gap-1 border p-3 admin-modal-field">
                                    <dt class="text-[11px] font-bold uppercase tracking-[.08em] admin-muted">Verification status</dt>
                                    <dd class="break-words font-semibold admin-heading">{{ ucfirst($user->agency->verification_status->value) }}</dd>
                                </div>
                                <div class="grid min-h-20 content-start gap-1 border p-3 admin-modal-field">
                                    <dt class="text-[11px] font-bold uppercase tracking-[.08em] admin-muted">Trust score</dt>
                                    <dd class="break-words font-semibold admin-heading">{{ $user->agency->trust_score }}</dd>
                                </div>
                                <div class="grid min-h-20 content-start gap-1 border p-3 admin-modal-field">
                                    <dt class="text-[11px] font-bold uppercase tracking-[.08em] admin-muted">Agency email</dt>
                                    <dd class="break-words font-semibold admin-heading">{{ $user->agency->email ?: 'Not provided' }}</dd>
                                </div>
                                <div class="grid min-h-20 content-start gap-1 border p-3 admin-modal-field">
                                    <dt class="text-[11px] font-bold uppercase tracking-[.08em] admin-muted">Agency phone</dt>
                                    <dd class="break-words font-semibold admin-heading">{{ $user->agency->phone ?: 'Not provided' }}</dd>
                                </div>
                                <div class="grid min-h-20 content-start gap-1 border p-3 admin-modal-field">
                                    <dt class="text-[11px] font-bold uppercase tracking-[.08em] admin-muted">Website</dt>
                                    <dd class="break-words font-semibold admin-heading">{{ $user->agency->website ?: 'Not provided' }}</dd>
                                </div>
                                @if ($user->agency->description)
                                    <div class="grid min-h-20 content-start gap-1 border p-3 admin-modal-field sm:col-span-2 lg:col-span-3">
                                        <dt class="text-[11px] font-bold uppercase tracking-[.08em] admin-muted">Description</dt>
                                        <dd class="break-words font-semibold admin-heading">{{ $user->agency->description }}</dd>
                                    </div>
                                @endif
                                <div class="grid min-h-20 content-start gap-1 border p-3 admin-modal-field">
                                    <dt class="text-[11px] font-bold uppercase tracking-[.08em] admin-muted">Countries served</dt>
                                    <dd class="break-words font-semibold admin-heading">{{ $user->agency->countries->pluck('name')->join(', ') ?: 'Not provided' }}</dd>
                                </div>
                                <div class="grid min-h-20 content-start gap-1 border p-3 admin-modal-field">
                                    <dt class="text-[11px] font-bold uppercase tracking-[.08em] admin-muted">Services</dt>
                                    <dd class="break-words font-semibold admin-heading">{{ $user->agency->services->pluck('name')->join(', ') ?: 'Not provided' }}</dd>
                                </div>
                            </dl>
                        </section>
                    @else
                        <section class="border p-4 text-sm admin-muted">This user does not have an agency profile.</section>
                    @endif
                </div>
                <footer class="flex shrink-0 items-center justify-end border-t px-5 py-3 sm:px-7">
                    <button type="button" class="admin-secondary-action inline-flex min-h-10 items-center border px-4 text-sm font-bold" data-close-user-modal>Close details</button>
                </footer>
            </section>
        </div>
    @endforeach

        <script>
            (() => {
                const sections = document.querySelector('[data-announcement-sections]');
                const template = document.querySelector('[data-announcement-section]').cloneNode(true);
                let sectionCount = 1;

                const renumber = () => {
                    [...sections.querySelectorAll('[data-announcement-section]')].forEach((section, index) => {
                        section.querySelectorAll('[data-announcement-number], [data-announcement-number-label]').forEach(el => el.textContent = String(index + 1));
                        const removeButton = section.querySelector('[data-remove-announcement]');
                        removeButton.classList.toggle('hidden', index === 0);
                        removeButton.classList.toggle('flex', index > 0);
                        section.querySelectorAll('[data-section-action]').forEach(button => {
                            const action = button.dataset.sectionAction;
                            button.value = `${index}:${action}`;
                        });
                        section.querySelectorAll('[name]').forEach(el => {
                            el.name = el.name.replace(/announcements\[\d+\]/, `announcements[${index}]`);
                        });
                    });
                };

                const bindSection = (section) => {
                    const refreshRecipientCount = () => {
                        const selectedCount = section.querySelectorAll('[data-recipient-input]:checked').length;
                        section.querySelector('[data-selected-recipient-count]').textContent = `${selectedCount} selected`;
                    };
                    const refreshAudience = () => {
                        const audience = section.querySelector('[data-audience-input]')?.value || 'everyone';
                        section.querySelector('[data-specific-recipient]').classList.toggle('hidden', audience !== 'specific');
                    };
                    section.querySelectorAll('[data-audience-option]').forEach(option => {
                        option.addEventListener('click', () => {
                            section.querySelectorAll('[data-audience-option]').forEach(item => item.classList.remove('is-selected'));
                            option.classList.add('is-selected');
                            section.querySelector('[data-audience-input]').value = option.dataset.audience;
                            refreshAudience();
                        });
                    });
                    section.querySelector('[data-recipient-search]')?.addEventListener('input', (event) => {
                        const query = event.target.value.toLowerCase();
                        section.querySelectorAll('[data-recipient-card]').forEach(card => card.classList.toggle('hidden', !card.dataset.searchText.includes(query)));
                    });
                    section.querySelectorAll('[data-recipient-input]').forEach(input => {
                        const card = input.closest('[data-recipient-card]');
                        const refreshSelection = () => {
                            card.classList.toggle('is-selected', input.checked);
                            refreshRecipientCount();
                        };

                        input.addEventListener('change', refreshSelection);
                        card.addEventListener('click', (event) => {
                            if (event.target.closest('[data-open-user-modal]')) return;
                            if (event.target !== input) input.checked = !input.checked;
                            refreshSelection();
                        });
                    });
                    section.querySelector('[data-remove-announcement]').addEventListener('click', () => {
                        section.remove();
                        renumber();
                    });
                    refreshAudience();
                    refreshRecipientCount();
                };

                bindSection(template);
                bindSection(sections.querySelector('[data-announcement-section]'));
                renumber();

                document.querySelector('[data-add-announcement]').addEventListener('click', () => {
                    const section = template.cloneNode(true);
                    sectionCount += 1;
                    section.querySelectorAll('[name], [id], [for]').forEach(el => {
                        if (el.name) el.name = el.name.replace(/announcements\[\d+\]/, `announcements[${sectionCount}]`);
                        if (el.id) el.id = el.id.replace(/-\d+$/, `-${sectionCount}`);
                        if (el.htmlFor) el.htmlFor = el.htmlFor.replace(/-\d+$/, `-${sectionCount}`);
                    });
                    section.querySelectorAll('input[type="text"], textarea').forEach(el => el.value = '');
                    section.querySelector('[data-audience-input]').value = 'everyone';
                    section.querySelectorAll('[data-recipient-input]').forEach(input => {
                        input.checked = false;
                    });
                    section.querySelectorAll('[data-audience-option]').forEach((option, index) => option.classList.toggle('is-selected', index === 0));
                    section.querySelectorAll('[data-recipient-card]').forEach(card => card.classList.remove('is-selected'));
                    sections.appendChild(section);
                    bindSection(section);
                    renumber();
                });

                document.addEventListener('click', (event) => {
                    const button = event.target.closest('[data-open-user-modal]');
                    if (! button) return;
                    event.stopPropagation();
                    const modal = document.getElementById(button.dataset.openUserModal);
                    modal?.classList.remove('hidden');
                    modal?.classList.add('flex');
                    document.body.classList.add('overflow-hidden');
                    modal?.querySelector('[data-close-user-modal]')?.focus();
                });

                document.querySelectorAll('[data-close-user-modal]').forEach(button => {
                    button.addEventListener('click', () => {
                        const modal = button.closest('[data-user-modal]');
                        modal?.classList.add('hidden');
                        modal?.classList.remove('flex');
                        document.body.classList.remove('overflow-hidden');
                    });
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key !== 'Escape') return;
                    document.querySelectorAll('[data-user-modal].flex').forEach(modal => {
                        modal.classList.add('hidden');
                        modal.classList.remove('flex');
                    });
                    document.body.classList.remove('overflow-hidden');
                });
            })();
        </script>
@endsection
