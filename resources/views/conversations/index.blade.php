<x-account-shell :title="__('messages.conversation_thread.inbox_title').' | TravelConnect'">
    <main class="min-h-screen px-5 py-8 text-[#173042] sm:px-8 lg:px-10 lg:py-10">
        <div class="mx-auto max-w-7xl">
            <header class="border-b border-[#e4e9e7] pb-7">
                <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.conversation_thread.inbox_title') }}</p>
                <h1 class="mt-2 font-serif text-4xl tracking-tight">{{ __('messages.conversation_thread.inbox_title') }}</h1>
                <p class="mt-3 max-w-2xl text-sm leading-6 text-[#607985]">{{ __('messages.conversation_thread.inbox_description') }}</p>
            </header>

            <section class="mt-8" aria-label="{{ __('messages.conversation_thread.inbox_title') }}">
                <form method="GET" action="{{ route('account.conversations.index', ['lang' => app()->getLocale()]) }}" role="search" class="dashboard-panel grid gap-3 border border-[#e4e9e7] bg-white p-4 shadow-sm sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                    <label for="conversation-search" class="text-xs font-bold uppercase tracking-[.16em] text-[#607985]">
                        {{ __('messages.conversation_thread.search_label') }}
                        <input id="conversation-search" type="search" name="search" value="{{ $search }}" maxlength="100" placeholder="{{ __('messages.conversation_thread.search_placeholder') }}" class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm font-normal text-[#173042] outline-none focus:border-[#e76f51]">
                    </label>
                    <button type="submit" class="min-h-11 bg-[#e76f51] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#d95f42]">{{ __('messages.search') }}</button>
                </form>

                <div class="mt-6 grid gap-4">
                    @forelse ($conversations as $conversation)
                        @php
                            $agency = $conversation->agency;
                            $latestMessage = $conversation->latestMessage;
                            $unreadCount = (int) ($conversation->unread_messages_count ?? 0);
                        @endphp
                        <article class="dashboard-panel border border-[#e4e9e7] bg-white p-5 shadow-sm sm:p-6">
                            <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('account.conversations.show', ['conversation' => $conversation->id, 'lang' => app()->getLocale()]) }}" class="break-words text-base font-bold text-[#173042] transition hover:text-[#e76f51]">
                                            {{ $conversation->subject ?: __('messages.conversation_thread.title') }}
                                        </a>
                                        <span class="border px-2.5 py-1 text-[10px] font-bold uppercase tracking-[.12em] {{ $conversation->status === 'closed' ? 'border-[#dbe3e5] bg-[#f1f6f4] text-[#607985]' : 'border-[#e76f51]/30 bg-[#fff1ed] text-[#c9553c]' }}">
                                            {{ $conversation->status === 'closed' ? __('messages.conversation_thread.closed') : __('messages.conversation_thread.open') }}
                                        </span>
                                        @if ($unreadCount > 0)
                                            <span class="border border-[#e76f51]/30 bg-[#fff1ed] px-2.5 py-1 text-[10px] font-bold uppercase tracking-[.12em] text-[#c9553c]">{{ trans_choice('messages.conversation_thread.unread_count', $unreadCount, ['count' => $unreadCount]) }}</span>
                                        @endif
                                    </div>

                                    <p class="mt-2 text-xs text-[#607985]">
                                        {{ $agency?->company_name ?? __('messages.conversation_thread.agency') }}
                                        <span aria-hidden="true">·</span>
                                        <time datetime="{{ $conversation->updated_at->toIso8601String() }}">{{ $conversation->updated_at->translatedFormat('d M Y') }}</time>
                                    </p>

                                    @if ($latestMessage)
                                        <p class="mt-4 break-words text-sm leading-6 text-[#607985]">{{ \Illuminate\Support\Str::limit($latestMessage->body, 180) }}</p>
                                    @else
                                        <p class="mt-4 text-sm leading-6 text-[#607985]">{{ __('messages.conversation_thread.empty_state') }}</p>
                                    @endif
                                </div>

                                <a href="{{ route('account.conversations.show', ['conversation' => $conversation->id, 'lang' => app()->getLocale()]) }}" class="inline-flex min-h-11 shrink-0 items-center justify-center border border-[#dbe3e5] px-4 py-2 text-sm font-bold text-[#173042] transition hover:border-[#e76f51] hover:text-[#c9553c]">
                                    {{ __('messages.conversation_thread.open_conversation') }}
                                </a>
                            </div>
                        </article>
                    @empty
                        <div class="border border-dashed border-[#cbd9d8] bg-white p-6 text-sm text-[#607985]" role="status">
                            <h2 class="font-bold text-[#173042]">{{ filled($search) ? __('messages.conversation_thread.no_search_results_title') : __('messages.conversation_thread.no_conversations_title') }}</h2>
                            <p class="mt-2 leading-6">{{ filled($search) ? __('messages.conversation_thread.no_search_results_description') : __('messages.conversation_thread.no_conversations_description') }}</p>
                        </div>
                    @endforelse
                </div>
            </section>

            @if ($conversations->hasPages())
                <div class="mt-6">{{ $conversations->links() }}</div>
            @endif
        </div>
    </main>
</x-account-shell>
