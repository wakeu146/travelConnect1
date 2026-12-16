@php
    $isAgencyThread = str_starts_with((string) ($backRoute ?? ''), 'agency.');
    $replyRecipientName = $isAgencyThread
        ? ($conversation->traveler?->name ?? __('messages.conversation_thread.participant'))
        : ($conversation->agency?->company_name ?? __('messages.conversation_thread.agency'));
@endphp

@if ($isAgencyThread)
    <x-agency-shell :title="$conversation->subject ?: __('messages.conversation_thread.title')">
        <div class="mx-auto max-w-6xl">
            <header class="mb-7 flex flex-col gap-4 border-b border-[#e4e9e7] pb-6 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <a href="{{ route($backRoute, ['lang' => app()->getLocale()]) }}" class="agency-accent-text inline-flex items-center gap-2 text-sm font-semibold">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h11"/></svg>
                        {{ __('messages.conversation_thread.back_to_inbox') }}
                    </a>
                    <p class="agency-text-subtle mt-5 text-xs font-bold uppercase tracking-[.16em]">{{ __('messages.conversation_thread.eyebrow') }}</p>
                    <h1 class="mt-2 break-words font-serif text-3xl tracking-tight sm:text-4xl">{{ $conversation->subject ?: __('messages.conversation_thread.title') }}</h1>
                    <div class="agency-text-subtle mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                        <span>{{ $conversation->traveler?->name ?? __('messages.conversation_thread.participant') }}</span>
                        <span aria-hidden="true">·</span>
                        <time datetime="{{ $conversation->created_at->toIso8601String() }}">{{ $conversation->created_at->translatedFormat('d M Y · H:i') }}</time>
                    </div>
                </div>
                <span class="agency-pill {{ $conversation->status === 'closed' ? 'agency-pill-neutral' : 'agency-pill-accent' }} w-fit border px-3 py-1 text-[10px] font-bold uppercase tracking-[.12em]">
                    {{ $conversation->status === 'closed' ? __('messages.conversation_thread.closed') : __('messages.conversation_thread.open') }}
                </span>
            </header>

            <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_18rem]">
                <div class="min-w-0">
                    <section data-conversation-thread aria-label="{{ __('messages.conversation_thread.messages') }}" class="agency-panel border shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e4e9e7] px-5 py-4">
                            <h2 class="text-sm font-bold">{{ __('messages.conversation_thread.messages') }}</h2>
                            <span class="agency-text-subtle text-xs">{{ __('messages.conversation_thread.message_count', ['count' => $messages->total()]) }}</span>
                        </div>
                        <div class="grid gap-4 p-5">
                            @forelse ($messages as $message)
                                @php
                                    $isMine = $message->sender_id === auth()->id();
                                @endphp
                                <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }}">
                                    <article data-conversation-bubble="{{ $isMine ? 'sent' : 'received' }}" class="max-w-[85%] border px-4 py-3 sm:max-w-[75%] {{ $isMine ? 'border-transparent bg-[#173042] text-white' : 'border-[#dbe3e5] bg-[#f7f8f6] text-[#173042]' }}">
                                        <div data-conversation-meta="{{ $isMine ? 'sent' : 'received' }}" class="mb-2 flex flex-wrap items-center justify-between gap-x-4 gap-y-1 text-[10px] font-bold uppercase tracking-[.12em] {{ $isMine ? 'text-[#dfe8ef]' : 'text-[#607985]' }}">
                                            <span>{{ $isMine ? __('messages.conversation_thread.you') : ($message->sender?->name ?? __('messages.conversation_thread.participant')) }}</span>
                                            <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->translatedFormat('d M Y · H:i') }}</time>
                                        </div>
                                        <p class="whitespace-pre-line break-words text-sm leading-6">{{ $message->body }}</p>
                                    </article>
                                </div>
                            @empty
                                <p class="agency-text-subtle border border-dashed border-[#dbe3e5] bg-[#f7f8f6] p-5 text-sm">{{ __('messages.conversation_thread.empty_state') }}</p>
                            @endforelse
                        </div>
                    </section>

                    @if ($conversation->status === 'open')
                        <form data-conversation-reply action="{{ route($sendRoute, ['conversation' => $conversation->id, 'lang' => app()->getLocale()]) }}" method="POST" class="agency-panel mt-6 border p-5 shadow-sm">
                            @csrf
                            <h2 id="conversation-reply-title" class="text-base font-bold">{{ __('messages.conversation_thread.reply_to', ['name' => $replyRecipientName]) }}</h2>
                            <label id="conversation-reply-label" for="conversation-message" class="agency-text-subtle mt-4 block text-xs font-bold uppercase tracking-[.14em]">{{ __('messages.conversation_thread.reply_label') }}</label>
                            <textarea id="conversation-message" name="body" rows="5" maxlength="4000" aria-labelledby="conversation-reply-title conversation-reply-label" class="agency-input mt-2 w-full border px-4 py-3 text-sm leading-6 outline-none focus:border-[#e76f51]" placeholder="{{ __('messages.conversation_thread.reply_placeholder') }}" required>{{ old('body') }}</textarea>
                            @error('body')
                                <p role="alert" class="mt-2 text-sm font-semibold text-[#b42318]">{{ $message }}</p>
                            @enderror
                            <div class="mt-4 flex justify-end">
                                <button type="submit" class="agency-button-primary border px-5 py-3 text-sm font-bold">{{ __('messages.conversation_thread.send') }}</button>
                            </div>
                        </form>
                    @else
                        <p role="status" class="agency-panel agency-text-subtle mt-6 border p-5 text-sm">{{ __('messages.conversation_thread.closed_notice') }}</p>
                    @endif

                    @if ($messages->hasPages())
                        <div class="mt-6">{{ $messages->links() }}</div>
                    @endif
                </div>

                <aside class="grid content-start gap-6">
                    <section class="agency-panel border p-5 shadow-sm" aria-labelledby="conversation-details-title">
                        <h2 id="conversation-details-title" class="text-sm font-bold">{{ __('messages.conversation_thread.details') }}</h2>
                        <dl class="mt-4 grid gap-4 text-sm">
                            <div>
                                <dt class="agency-text-subtle text-xs">{{ __('messages.conversation_thread.participant') }}</dt>
                                <dd class="mt-2 flex items-center gap-3">
                                    <x-agency.traveler-avatar :traveler="$conversation->traveler" :fallback="__('messages.conversation_thread.participant')" size="h-10 w-10" />
                                    <span class="break-words font-semibold">{{ $conversation->traveler?->name ?? __('messages.conversation_thread.participant') }}</span>
                                </dd>
                                @if ($conversation->traveler?->email)
                                    <dd class="agency-text-subtle mt-2 break-all text-xs">{{ $conversation->traveler->email }}</dd>
                                @endif
                                @if ($conversation->traveler?->phone)
                                    <dd class="agency-text-subtle mt-1 text-xs">{{ $conversation->traveler->phone }}</dd>
                                @endif
                            </div>
                            <div>
                                <dt class="agency-text-subtle text-xs">{{ __('messages.conversation_thread.started') }}</dt>
                                <dd class="mt-1 font-semibold">{{ $conversation->created_at->translatedFormat('d M Y, H:i') }}</dd>
                            </div>
                        </dl>
                    </section>

                    @if ($conversation->booking)
                        <section class="agency-panel border p-5 shadow-sm" aria-labelledby="conversation-booking-title">
                            <h2 id="conversation-booking-title" class="text-sm font-bold">{{ __('messages.conversation_thread.related_booking') }}</h2>
                            <p class="agency-text-subtle mt-4 text-xs">{{ __('messages.conversation_thread.booking_reference') }}</p>
                            <p class="mt-1 break-all font-semibold">{{ $conversation->booking->booking_reference ?? __('messages.not_available') }}</p>
                            @if ($conversation->booking->package?->title)
                                <p class="agency-text-subtle mt-4 text-xs">{{ __('messages.conversation_thread.trip') }}</p>
                                <p class="mt-1 break-words text-sm font-semibold">{{ $conversation->booking->package->title }}</p>
                            @endif
                        </section>
                    @endif
                </aside>
            </div>
        </div>
    </x-agency-shell>
@else
    <x-account-shell :title="($conversation->subject ?: __('messages.conversation_thread.title')).' | TravelConnect'">
        <main class="mx-auto grid max-w-7xl gap-6 px-5 py-8 text-[#173042] sm:px-8 lg:px-10 lg:py-10">
            <header class="flex flex-col gap-4 border-b border-[#e4e9e7] pb-6 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <a href="{{ route($backRoute, ['lang' => app()->getLocale()]) }}" class="inline-flex items-center gap-2 text-sm font-semibold text-[#607985] transition hover:text-[#e76f51]">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h11"/></svg>
                        {{ __('messages.conversation_thread.back_to_inbox') }}
                    </a>
                    <p class="mt-5 text-xs font-bold uppercase tracking-[.16em] text-[#e76f51]">{{ __('messages.conversation_thread.traveler_eyebrow') }}</p>
                    <h1 class="mt-2 break-words font-serif text-3xl tracking-tight sm:text-4xl">{{ $conversation->subject ?: __('messages.conversation_thread.title') }}</h1>
                    <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-[#607985]">
                        <span>{{ $conversation->agency?->company_name ?? __('messages.conversation_thread.agency') }}</span>
                        <span aria-hidden="true">·</span>
                        <time datetime="{{ $conversation->created_at->toIso8601String() }}">{{ $conversation->created_at->translatedFormat('d M Y · H:i') }}</time>
                    </div>
                </div>
                <span class="inline-flex w-fit items-center border px-3 py-1 text-[10px] font-bold uppercase tracking-[.12em] {{ $conversation->status === 'closed' ? 'border-[#dbe3e5] bg-[#f1f6f4] text-[#607985]' : 'border-[#e76f51]/30 bg-[#fff1ed] text-[#c9553c]' }}">
                    {{ $conversation->status === 'closed' ? __('messages.conversation_thread.closed') : __('messages.conversation_thread.open') }}
                </span>
            </header>

            <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_18rem]">
                <div class="min-w-0">
                    <section data-conversation-thread aria-label="{{ __('messages.conversation_thread.messages') }}" class="dashboard-panel border border-[#e7eceb] bg-white shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e7eceb] px-5 py-4">
                            <h2 class="text-sm font-bold">{{ __('messages.conversation_thread.messages') }}</h2>
                            <span class="text-xs text-[#607985]">{{ __('messages.conversation_thread.message_count', ['count' => $messages->total()]) }}</span>
                        </div>
                        <div class="grid gap-4 p-5">
                            @forelse ($messages as $message)
                                @php
                                    $isMine = $message->sender_id === auth()->id();
                                @endphp
                                <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }}">
                                    <article data-conversation-bubble="{{ $isMine ? 'sent' : 'received' }}" class="max-w-[85%] border px-4 py-3 sm:max-w-[75%] {{ $isMine ? 'border-transparent' : 'border-[#dbe3e5]' }}">
                                        <div data-conversation-meta="{{ $isMine ? 'sent' : 'received' }}" class="mb-2 flex flex-wrap items-center justify-between gap-x-4 gap-y-1 text-[10px] font-bold uppercase tracking-[.12em]">
                                            <span>{{ $isMine ? __('messages.conversation_thread.you') : ($isAgencyThread ? ($message->sender?->name ?? __('messages.conversation_thread.participant')) : ($conversation->agency?->company_name ?? __('messages.conversation_thread.agency'))) }}</span>
                                            <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->translatedFormat('d M Y · H:i') }}</time>
                                        </div>
                                        <p class="whitespace-pre-line break-words text-sm leading-6">{{ $message->body }}</p>
                                    </article>
                                </div>
                            @empty
                                <p class="border border-dashed border-[#dbe3e5] bg-[#f7f8f6] p-5 text-sm text-[#607985]">{{ __('messages.conversation_thread.empty_state') }}</p>
                            @endforelse
                        </div>
                    </section>

                    @if ($conversation->status === 'open' && $canTravelerReply)
                        <form data-conversation-reply action="{{ route($sendRoute, ['conversation' => $conversation->id, 'lang' => app()->getLocale()]) }}" method="POST" class="dashboard-panel mt-6 grid gap-4 border border-[#e7eceb] bg-white p-5 shadow-sm sm:p-6">
                            @csrf
                            <h2 id="conversation-reply-title" class="text-base font-bold">{{ __('messages.conversation_thread.reply_to', ['name' => $replyRecipientName]) }}</h2>
                            <label id="conversation-reply-label" for="conversation-message" class="text-xs font-bold uppercase tracking-[.14em] text-[#607985]">{{ __('messages.conversation_thread.reply_label') }}</label>
                            <textarea id="conversation-message" name="body" rows="4" maxlength="4000" aria-labelledby="conversation-reply-title conversation-reply-label" class="w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm leading-6 text-[#173042] outline-none focus:border-[#e76f51]" placeholder="{{ __('messages.conversation_thread.traveler_reply_placeholder') }}" required>{{ old('body') }}</textarea>
                            @error('body')
                                <p role="alert" class="text-sm font-semibold text-[#b42318]">{{ $message }}</p>
                            @enderror
                            <div class="flex justify-end">
                                <button type="submit" class="inline-flex min-h-11 items-center justify-center bg-[#e76f51] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#d95f42]">{{ __('messages.conversation_thread.traveler_send') }}</button>
                            </div>
                        </form>
                    @elseif ($conversation->status === 'open')
                        <p role="status" class="mt-6 border border-[#dbe3e5] bg-[#f1f6f4] p-5 text-sm text-[#607985]">{{ __('messages.conversation_thread.awaiting_agency_reply') }}</p>
                    @else
                        <p role="status" class="mt-6 border border-[#dbe3e5] bg-[#f1f6f4] p-5 text-sm text-[#607985]">{{ __('messages.conversation_thread.closed_notice') }}</p>
                    @endif

                    @if ($messages->hasPages())
                        <div class="mt-6">{{ $messages->links() }}</div>
                    @endif
                </div>

                <aside class="grid content-start gap-6">
                    <section class="dashboard-panel border border-[#e7eceb] bg-white p-5 shadow-sm" aria-labelledby="conversation-details-title">
                        <h2 id="conversation-details-title" class="text-sm font-bold">{{ __('messages.conversation_thread.details') }}</h2>
                        <dl class="mt-4 grid gap-4 text-sm">
                            <div>
                                <dt class="text-xs text-[#607985]">{{ __('messages.conversation_thread.agency') }}</dt>
                                <dd class="mt-1 break-words font-semibold">{{ $conversation->agency?->company_name ?? __('messages.conversation_thread.agency') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-[#607985]">{{ __('messages.conversation_thread.started') }}</dt>
                                <dd class="mt-1 font-semibold">{{ $conversation->created_at->translatedFormat('d M Y, H:i') }}</dd>
                            </div>
                        </dl>
                    </section>

                    @if ($conversation->booking)
                        <section class="dashboard-panel border border-[#e7eceb] bg-white p-5 shadow-sm" aria-labelledby="conversation-booking-title">
                            <h2 id="conversation-booking-title" class="text-sm font-bold">{{ __('messages.conversation_thread.related_booking') }}</h2>
                            <p class="mt-4 text-xs text-[#607985]">{{ __('messages.conversation_thread.booking_reference') }}</p>
                            <p class="mt-1 break-all font-semibold">{{ $conversation->booking->booking_reference ?? __('messages.not_available') }}</p>
                            @if ($conversation->booking->package?->title)
                                <p class="mt-4 text-xs text-[#607985]">{{ __('messages.conversation_thread.trip') }}</p>
                                <p class="mt-1 break-words text-sm font-semibold">{{ $conversation->booking->package->title }}</p>
                            @endif
                        </section>
                    @endif
                </aside>
            </div>
        </main>
    </x-account-shell>
@endif
