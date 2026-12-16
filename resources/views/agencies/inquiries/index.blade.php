<x-agency-shell>
    <x-agency.page-header :eyebrow="__('messages.inquiries')" :title="__('messages.recent_inquiries')" :description="__('messages.inquiries_needing_response')" />

    @if (session('inquiry_close_status') || session('inquiry_delete_status'))
        <div class="mb-6 flex items-start gap-3 border border-[#dfeae8] bg-[#edfaf6] px-4 py-3 text-sm font-semibold text-[#1d5d4e]" role="status">
            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center border border-[#2f9e7a] text-xs" aria-hidden="true">✓</span>
            <span>{{ session('inquiry_close_status') ?? session('inquiry_delete_status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 border border-[#fda29b] bg-[#fef3f2] px-4 py-3 text-sm text-[#b42318]" role="alert">
            <ul class="grid gap-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="agency-panel mb-6 overflow-hidden border shadow-sm" aria-label="{{ __('messages.inquiries') }}">
        <div class="grid gap-5 p-5 lg:grid-cols-[minmax(12rem,.7fr)_minmax(0,1.3fr)] lg:items-end">
            <div>
                <p class="agency-accent-text text-xs font-bold uppercase tracking-[.16em]">{{ __('messages.inquiries') }}</p>
                <p class="agency-text-subtle mt-2 text-sm">{{ $inquiries->total() }} {{ __('messages.inquiries') }}</p>
            </div>
            <form method="GET" action="{{ route('agency.inquiries.index', ['lang' => app()->getLocale()]) }}" class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_12rem_auto] sm:items-end">
                <div>
                    <label class="text-xs font-bold uppercase tracking-[.16em] agency-text-subtle" for="inquiry-search">{{ __('messages.search') }}</label>
                        <input id="inquiry-search" name="search" type="search" value="{{ $search }}" class="agency-input mt-2 w-full border px-4 py-3 text-sm" placeholder="{{ __('messages.search') }}">
                </div>
                <div>
                    <label class="text-xs font-bold uppercase tracking-[.16em] agency-text-subtle" for="inquiry-status">{{ __('messages.status') }}</label>
                    <select id="inquiry-status" name="status" class="agency-input mt-2 w-full border px-4 py-3 text-sm">
                        <option value="">{{ __('messages.all_statuses') }}</option>
                        @foreach (['open', 'responded', 'closed'] as $inquiryState)
                            <option value="{{ $inquiryState }}" @selected($status === $inquiryState)>{{ __('messages.inquiry_status_'.$inquiryState) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="agency-button-primary inline-flex min-h-11 items-center justify-center px-4 text-sm font-bold">{{ __('messages.search') }}</button>
                    @if ($search !== '' || $status !== '')
                        <a href="{{ route('agency.inquiries.index', ['lang' => app()->getLocale()]) }}" class="agency-button-secondary inline-flex min-h-11 items-center justify-center border px-4 text-sm font-semibold">{{ __('messages.clear_filters') }}</a>
                    @endif
                </div>
            </form>
        </div>
    </section>

    @php
        $inquiryStatusFilters = [
            '' => ['label' => __('messages.all_statuses'), 'count' => $totalInquiryCount],
            'open' => ['label' => __('messages.inquiry_status_open'), 'count' => $inquiryCounts->get('open', 0)],
            'responded' => ['label' => __('messages.inquiry_status_responded'), 'count' => $inquiryCounts->get('responded', 0)],
            'closed' => ['label' => __('messages.inquiry_status_closed'), 'count' => $inquiryCounts->get('closed', 0)],
        ];
    @endphp
    <nav class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4" aria-label="{{ __('messages.inquiry_status_filters') }}" data-inquiry-status-filters>
        @foreach ($inquiryStatusFilters as $filterStatus => $filter)
            @php
                $filterUrl = route('agency.inquiries.index', array_filter([
                    'lang' => app()->getLocale(),
                    'search' => $search !== '' ? $search : null,
                    'status' => $filterStatus !== '' ? $filterStatus : null,
                ], fn ($value): bool => $value !== null && $value !== ''));
                $isStatusSelected = $status === $filterStatus;
            @endphp
            <a href="{{ $filterUrl }}" data-inquiry-status-filter="{{ $filterStatus === '' ? 'all' : $filterStatus }}" @if ($isStatusSelected) aria-current="page" @endif class="agency-panel flex items-center justify-between gap-3 border p-4 text-sm font-semibold transition hover:border-[#e76f51] {{ $isStatusSelected ? 'border-[#e76f51] text-[#e76f51]' : 'agency-text-primary' }}">
                <span>{{ $filter['label'] }}</span>
                <span class="tabular-nums" data-inquiry-status-count="{{ $filterStatus === '' ? 'all' : $filterStatus }}">{{ $filter['count'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="grid gap-4">
        @forelse ($inquiries as $inquiry)
            @php
                $inquiryStatus = $inquiry->getRawOriginal('status');
                $inquiryBadgeClass = match ($inquiryStatus) {
                    'open' => 'agency-pill-accent',
                    'responded' => 'agency-pill-warning',
                    'closed' => 'agency-pill-success',
                    default => 'agency-pill-neutral',
                };
            @endphp
            <article class="agency-panel overflow-hidden border shadow-sm">
                <header class="flex flex-col gap-4 border-b agency-divider p-5 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-3">
                            <h2 class="agency-text-primary text-lg font-bold">{{ $inquiry->subject }}</h2>
                            <span class="agency-pill {{ $inquiryBadgeClass }} w-fit px-3 py-1 text-[10px] font-bold uppercase tracking-[.12em]">{{ __('messages.inquiry_status_'.$inquiryStatus) }}</span>
                        </div>
                        <div class="agency-text-subtle mt-3 flex items-center gap-2 text-xs">
                            <x-agency.traveler-avatar :traveler="$inquiry->user" size="h-8 w-8" />
                            <span class="font-semibold">{{ $inquiry->user?->name ?? __('messages.traveler') }}</span>
                            <span aria-hidden="true">·</span>
                            <time datetime="{{ $inquiry->created_at->toDateString() }}">{{ $inquiry->created_at->translatedFormat('d M Y') }}</time>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        @if ($inquiryStatus === 'closed')
                            <form action="{{ route('agency.inquiries.destroy', ['inquiry' => $inquiry->id, 'lang' => app()->getLocale()]) }}" method="POST" onsubmit='return confirm(@json(__('messages.delete_inquiry_confirm')));'>
                                @csrf
                                @method('DELETE')
                                <button type="submit" data-inquiry-delete-icon class="delete-icon-button" aria-label="{{ __('messages.delete_closed_inquiry') }}" title="{{ __('messages.delete_closed_inquiry') }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M5 7l1 14h12l1-14M9 7V4h6v3"/></svg>
                                </button>
                            </form>
                        @else
                            <form action="{{ route('agency.inquiries.close', ['inquiry' => $inquiry->id, 'lang' => app()->getLocale()]) }}" method="POST">
                                @csrf
                                <button type="submit" class="agency-button-secondary inline-flex min-h-10 items-center justify-center border px-3 text-xs font-bold">{{ __('messages.close_inquiry') }}</button>
                            </form>
                        @endif
                    </div>
                </header>

                <div class="grid gap-5 p-5 xl:grid-cols-[minmax(0,1.3fr)_minmax(18rem,.7fr)]">
                    <section class="agency-text-primary whitespace-pre-line text-sm leading-7">
                        {{ $inquiry->message }}
                    </section>

                    <div class="grid content-start gap-4">
                        @if ($inquiry->hasReply())
                            <section class="agency-panel-muted border p-4">
                                <p class="agency-text-subtle text-xs font-bold uppercase tracking-[.15em]">{{ __('messages.reply') }}</p>
                                <p class="agency-text-primary mt-2 whitespace-pre-line text-sm leading-6">{{ $inquiry->reply_message }}</p>
                            </section>
                        @endif
                        @unless ($inquiry->hasReply() || $inquiryStatus === 'closed')
                            <form action="{{ route('agency.inquiries.reply', ['inquiry' => $inquiry->id, 'lang' => app()->getLocale()]) }}" method="POST" class="grid gap-3 border border-[#dfeae8] p-4">
                                @csrf
                                <label for="reply-message-{{ $inquiry->id }}" class="agency-text-subtle text-xs font-bold uppercase tracking-[.15em]">{{ __('messages.reply_message') }}</label>
                                <textarea id="reply-message-{{ $inquiry->id }}" name="reply_message" rows="4" class="agency-input w-full border px-3 py-2 text-sm" placeholder="{{ __('messages.reply_to_traveler') }}" required></textarea>
                                <button type="submit" class="agency-button-primary inline-flex min-h-10 items-center justify-center justify-self-start px-4 text-xs font-bold">{{ __('messages.send_reply') }}</button>
                            </form>
                        @endunless
                    </div>
                </div>
            </article>
        @empty
            <x-agency.empty-state :title="$search !== '' || $status !== '' ? __('messages.no_matching_inquiries') : __('messages.no_recent_inquiries')" :description="__('messages.inquiries_needing_response')" />
        @endforelse
    </div>

    @if ($inquiries->hasPages())
        <div class="mt-6">{{ $inquiries->links() }}</div>
    @endif
</x-agency-shell>
