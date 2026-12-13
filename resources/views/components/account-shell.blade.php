@props(['title' => 'TravelConnect'])
@if (auth()->user()?->isAgencyOwner())
    <x-agency-shell :title="$title">{{ $slot }}</x-agency-shell>
@else
<x-auth-layout :title="$title">
    <div data-account-shell class="dashboard-shell min-h-screen bg-[#f7f8f6] text-[#173042] transition-colors duration-300">
        <aside data-account-sidebar class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-[#e4e9e7] bg-white px-5 py-6 shadow-xl transition-transform duration-300 lg:translate-x-0 lg:shadow-none">
            <div class="flex items-center justify-between gap-2 px-2"><div data-account-brand class="flex min-w-0 items-center"><x-brand-logo variant="both" class="h-8 w-auto shrink-0 sm:h-10"></x-brand-logo></div><div class="flex items-center gap-1"><button type="button" data-account-expand class="hidden h-9 w-9 items-center justify-center rounded-lg text-[#607985] hover:bg-[#f1f6f4]" aria-label="{{ __('messages.expand_navigation') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true"><path d="m9 5 6 7-6 7"/></svg></button><button type="button" data-account-collapse class="hidden h-9 w-9 items-center justify-center rounded-lg text-[#607985] hover:bg-[#f1f6f4] lg:flex" aria-label="{{ __('messages.collapse_navigation') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true"><path d="m15 5-6 7 6 7"/></svg></button><button type="button" data-account-close class="flex h-9 w-9 items-center justify-center rounded-lg text-[#607985] hover:bg-[#f1f6f4] lg:hidden" aria-label="{{ __('messages.close_navigation') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></div></div>
            <div class="mt-10">
                <p data-account-label class="px-3 text-[10px] font-bold uppercase tracking-[.2em] text-[#9aadb2]">{{ __('messages.workspace') }}</p>
                <nav class="mt-3 grid gap-1" aria-label="{{ __('messages.dashboard_navigation') }}">
                    @php($activeAccountLink = 'bg-[#f1f6f4] text-[#e76f51] flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold')
                    @php($inactiveAccountLink = 'text-[#607985] flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold hover:bg-[#f7f8f6] hover:text-[#173042]')
                    @php($isOverviewActive = request()->routeIs('dashboard'))
                    <a title="{{ __('messages.overview') }}" href="{{ route('dashboard', ['lang' => app()->getLocale()]) }}#overview" aria-current="{{ $isOverviewActive ? 'page' : 'false' }}" class="{{ $isOverviewActive ? $activeAccountLink : $inactiveAccountLink }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/></svg>
                        <span data-account-label>{{ __('messages.overview') }}</span>
                    </a>
                    @php($isDiscoverActive = request()->routeIs('account.discover') || request()->routeIs('agency.show'))
                    <a title="{{ __('messages.discover_agencies') }}" href="{{ route('account.discover', ['lang' => app()->getLocale()]) }}" aria-current="{{ $isDiscoverActive ? 'page' : 'false' }}" class="{{ $isDiscoverActive ? $activeAccountLink : $inactiveAccountLink }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16.5 16.5 4 4"/></svg>
                        <span data-account-label>{{ __('messages.discover_agencies') }}</span>
                    </a>
                    @php($isSavedActive = request()->routeIs('account.saved'))
                    <a title="{{ __('messages.saved_agencies') }}" href="{{ route('account.saved', ['lang' => app()->getLocale()]) }}" aria-current="{{ $isSavedActive ? 'page' : 'false' }}" class="{{ $isSavedActive ? $activeAccountLink : $inactiveAccountLink }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0" aria-hidden="true"><path d="M6 4h12v16l-6-3-6 3V4Z"/></svg>
                        <span data-account-label>{{ __('messages.saved_agencies') }}</span>
                    </a>
                    @if (auth()->user()?->isTraveler())
                        @php($isPackagesActive = request()->routeIs('account.packages.*'))
                        <a title="{{ __('messages.travel_packages') }}" href="{{ route('account.packages.index', ['lang' => app()->getLocale()]) }}" aria-current="{{ $isPackagesActive ? 'page' : 'false' }}" class="{{ $isPackagesActive ? $activeAccountLink : $inactiveAccountLink }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0" aria-hidden="true"><rect x="4" y="5" width="16" height="14"/><path d="M8 9h8M8 13h8"/></svg>
                            <span data-account-label>{{ __('messages.travel_packages') }}</span>
                        </a>
                        @php($isBookingsActive = request()->routeIs('account.bookings*') || request()->routeIs('bookings.*'))
                        <a title="{{ __('messages.booking') }}" href="{{ route('account.bookings', ['lang' => app()->getLocale()]) }}" aria-current="{{ $isBookingsActive ? 'page' : 'false' }}" class="{{ $isBookingsActive ? $activeAccountLink : $inactiveAccountLink }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/></svg>
                            <span data-account-label>{{ __('messages.booking') }}</span>
                        </a>
                        @php($isCustomRequestsActive = request()->routeIs('account.custom-requests.*'))
                        <a title="{{ __('messages.custom_requests.custom_request') }}" href="{{ route('account.custom-requests.create', ['lang' => app()->getLocale()]) }}" aria-current="{{ $isCustomRequestsActive ? 'page' : 'false' }}" class="{{ $isCustomRequestsActive ? $activeAccountLink : $inactiveAccountLink }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-3"/><path d="M18 2v6m3-3h-6M7 8h5M7 12h10M7 16h10"/></svg>
                            <span data-account-label>{{ __('messages.custom_requests.custom_request') }}</span>
                        </a>
                        @php($isIssuesActive = request()->routeIs('account.issues.*'))
                        <a title="{{ __('messages.traveler_issues.my_reports') }}" href="{{ route('account.issues.index', ['lang' => app()->getLocale()]) }}" aria-current="{{ $isIssuesActive ? 'page' : 'false' }}" class="{{ $isIssuesActive ? $activeAccountLink : $inactiveAccountLink }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0" aria-hidden="true"><path d="M12 8v4m0 4h.01M5 20h14a1 1 0 0 0 .87-1.5l-7-12a1 1 0 0 0-1.74 0l-7 12A1 1 0 0 0 5 20Z"/></svg>
                            <span data-account-label>{{ __('messages.traveler_issues.my_reports') }}</span>
                        </a>
                    @endif
                    @php($isActivityActive = request()->routeIs('account.activity'))
                    <a title="{{ __('messages.my_activity') }}" href="{{ route('account.activity', ['lang' => app()->getLocale()]) }}" aria-current="{{ $isActivityActive ? 'page' : 'false' }}" class="{{ $isActivityActive ? $activeAccountLink : $inactiveAccountLink }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0" aria-hidden="true"><path d="M4 6h16M4 12h10M4 18h7"/></svg>
                        <span data-account-label>{{ __('messages.my_activity') }}</span>
                    </a>
                    @php($isSettingsActive = request()->routeIs('settings*'))
                    <a title="{{ __('messages.settings') }}" href="{{ route('settings', ['lang' => app()->getLocale()]) }}" aria-current="{{ $isSettingsActive ? 'page' : 'false' }}" class="{{ $isSettingsActive ? $activeAccountLink : $inactiveAccountLink }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.8 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 8.92 4.8a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l.06.06A1.65 1.65 0 0 0 19.4 9c.25.6.84 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
                        <span data-account-label>{{ __('messages.settings') }}</span>
                    </a>
                </nav>
            </div>            <div class="mt-auto border-t border-[#e4e9e7] pt-5"><a href="{{ route('settings', ['lang' => app()->getLocale()]) }}" class="flex items-center gap-3 rounded-xl px-2 py-2 transition hover:bg-[#f7f8f6]"><span class="flex h-10 w-10 items-center justify-center overflow-hidden rounded-full bg-[#173042] text-sm font-bold text-white">@if (auth()->user()->profile_photo_path)<img src="{{ auth()->user()->profilePhotoUrl() }}" alt="{{ auth()->user()->name }}" class="h-full w-full object-cover">@else{{ str(auth()->user()->name)->substr(0, 1)->upper() }}@endif</span><span data-account-label class="min-w-0"><span class="block truncate text-sm font-bold">{{ auth()->user()->name }}</span><span class="block truncate text-xs text-[#607985]">{{ __('messages.settings') }}</span></span></a><form action="{{ route('logout') }}" method="POST" class="mt-3">@csrf<button type="submit" title="{{ __('messages.logout') }}" class="account-logout flex w-full items-center gap-3 rounded-xl border border-[#dbe3e5] px-3 py-2.5 text-sm font-semibold text-[#607985] transition hover:border-[#e76f51] hover:bg-[#fff1ed] hover:text-[#e76f51]"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0" aria-hidden="true"><path d="M10 5H5a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h5M13 8l4 4-4 4M8 12h9"/></svg><span data-account-label>{{ __('messages.logout') }}</span></button></form></div>
                <div data-profile-menu class="relative mt-auto border-t border-[#e4e9e7] pt-5"><button type="button" data-profile-trigger aria-expanded="false" aria-haspopup="true" class="flex w-full items-center gap-3 rounded-xl px-2 py-2 text-left transition hover:bg-[#f7f8f6]"><span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#173042] text-sm font-bold text-white">@if (auth()->user()->profile_photo_path)<img src="{{ auth()->user()->profilePhotoUrl() }}" alt="{{ auth()->user()->name }}" class="h-full w-full object-cover">@else{{ str(auth()->user()->name)->substr(0, 1)->upper() }}@endif</span><span data-account-label class="min-w-0"><span class="block truncate text-sm font-bold">{{ auth()->user()->name }}</span><span class="block truncate text-xs text-[#607985]">{{ __('messages.settings') }}</span></span><svg data-account-label viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ml-auto h-4 w-4 text-[#9aadb2]" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button><div data-profile-dropdown class="absolute bottom-full left-0 z-20 mb-2 hidden w-full rounded-xl border border-[#dbe3e5] bg-white p-2 shadow-xl"><a href="{{ route('settings', ['lang' => app()->getLocale()]) }}" class="flex items-center rounded-lg px-3 py-2.5 text-sm font-semibold text-[#607985] hover:bg-[#f7f8f6] hover:text-[#173042]">{{ __('messages.settings') }}</a><form action="{{ route('logout') }}" method="POST">@csrf<button type="submit" class="flex w-full items-center rounded-lg px-3 py-2.5 text-left text-sm font-semibold text-[#607985] hover:bg-[#fff1ed] hover:text-[#e76f51]">{{ __('messages.logout') }}</button></form></div></div>
        </aside>
        <div data-account-backdrop class="fixed inset-0 z-40 hidden bg-[#102936]/40 opacity-0 transition-opacity duration-300 lg:hidden"></div>
        <div data-account-main class="lg:pl-72">
            <header class="sticky top-0 z-30 border-b border-[#e4e9e7] bg-white/95 px-5 py-4 backdrop-blur sm:px-8">
                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" data-account-open class="flex h-10 w-10 shrink-0 items-center justify-center border border-[#dbe3e5] text-[#173042] lg:hidden" aria-label="{{ __('messages.open_navigation') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <form action="{{ route('account.discover', ['lang' => app()->getLocale()]) }}" method="GET" class="relative order-last w-full sm:order-none sm:flex-1 lg:max-w-xl">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-[#9aadb2]" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16.5 16.5 4 4"/></svg>
                        <input type="search" name="search" placeholder="{{ __('messages.search_agencies_or_destinations') }}" class="w-full border border-[#dbe3e5] bg-[#f7f8f6] py-3 pl-12 pr-4 text-sm outline-none focus:border-[#e76f51]">
                        <input type="hidden" name="type" value="{{ request('type', 'all') }}" data-search-type-input>
                    </form>

                    <div class="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-2">
                        <div class="relative">
                            <button type="button" class="account-header-control flex h-9 w-9 items-center justify-center text-[#607985]" aria-label="{{ __('messages.admin_nav.select_language') }}" aria-controls="account-language-menu" aria-haspopup="true" aria-expanded="false" data-account-popover-toggle="account-language-menu">
                                <x-admin.icon name="languages" class="h-5 w-5" />
                            </button>
                            <section id="account-language-menu" class="absolute right-0 top-full z-50 mt-2 hidden w-52 border border-[#dbe3e5] bg-white p-2 shadow-xl" aria-label="{{ __('messages.language') }}" data-account-popover>
                                <p class="px-3 py-2 text-xs font-bold uppercase tracking-[.12em] text-[#607985]">{{ __('messages.language') }}</p>
                                <div class="grid gap-1" role="group" aria-label="{{ __('messages.admin_nav.select_language') }}">
                                    <button type="button" lang="en" aria-label="{{ __('messages.admin_nav.switch_language_to_english') }}" aria-pressed="{{ app()->getLocale() === 'en' ? 'true' : 'false' }}" data-lang-button data-account-locale="en" class="account-language-button flex w-full items-center gap-3 px-3 py-2.5 text-left text-sm font-semibold"><x-language-flag locale="en" /><span>English</span></button>
                                    <button type="button" lang="fr" aria-label="{{ __('messages.admin_nav.switch_language_to_french') }}" aria-pressed="{{ app()->getLocale() === 'fr' ? 'true' : 'false' }}" data-lang-button data-account-locale="fr" class="account-language-button flex w-full items-center gap-3 px-3 py-2.5 text-left text-sm font-semibold"><x-language-flag locale="fr" /><span>Français</span></button>
                                </div>
                            </section>
                        </div>
                        <button type="button" data-account-theme class="account-header-control flex h-9 w-9 items-center justify-center rounded-lg text-[#607985]" aria-label="{{ __('messages.toggle_theme') }}" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4.5 w-4.5" aria-hidden="true"><path d="M20.5 15.2A8.5 8.5 0 0 1 8.8 3.5 8.5 8.5 0 1 0 20.5 15.2Z"/></svg>
                        </button>
                        <div class="relative">
                            <button type="button" class="account-header-control relative flex h-9 w-9 items-center justify-center rounded-lg text-[#607985]" aria-label="{{ __('messages.notifications') }}" aria-controls="account-notifications" aria-expanded="false" data-account-popover-toggle="account-notifications">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4.5 w-4.5" aria-hidden="true"><path d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
                                @if ($travelerUnreadNotificationCount > 0)
                                    <span class="absolute -right-1.5 -top-1 flex min-h-5 min-w-5 items-center justify-center rounded-full bg-[#e76f51] px-1 text-[10px] font-bold text-white">{{ $travelerUnreadNotificationCount > 99 ? '99+' : $travelerUnreadNotificationCount }}</span>
                                @endif
                            </button>
                            <section id="account-notifications" class="fixed left-1/2 top-16 z-50 mt-2 hidden w-[min(22rem,calc(100vw-1.5rem))] -translate-x-1/2 border border-[#dbe3e5] bg-white p-3.5 shadow-xl sm:absolute sm:left-auto sm:right-0 sm:top-full sm:translate-x-0" aria-label="{{ __('messages.notifications') }}" data-account-popover>
                                <div class="flex items-center justify-between gap-3 border-b border-[#e4e9e7] pb-3">
                                    <div class="grid gap-1">
                                        <h2 class="text-sm font-bold">{{ __('messages.notifications') }}</h2>
                                        <p class="text-xs text-[#607985]">{{ $travelerUnreadNotificationCount }} {{ __('messages.unread_notifications') }}</p>
                                    </div>
                                </div>
                                <div class="max-h-[min(50vh,24rem)] overflow-y-auto">
                                    @forelse ($travelerNotifications as $notification)
                                        @php($notificationData = $notification->data ?? [])
                                        <article class="flex items-start gap-3 border-b border-[#e4e9e7] py-3 last:border-b-0">
                                            <span class="mt-1.5 h-2.5 w-2.5 shrink-0 {{ is_null($notification->read_at) ? 'bg-[#e76f51]' : 'bg-transparent' }}" @if (is_null($notification->read_at)) aria-label="{{ __('messages.unread_notifications') }}" @endif></span>
                                            <span class="grid min-w-0 flex-1 gap-1">
                                                <span class="text-sm font-bold">{{ $notificationData['title'] ?? __('messages.notifications') }}</span>
                                                @if (! empty($notificationData['message']))
                                                    <span class="break-words text-sm leading-6 text-[#607985]">{{ $notificationData['message'] }}</span>
                                                @endif
                                                <span class="text-xs text-[#607985]">{{ $notification->created_at->locale(app()->getLocale())->diffForHumans() }}</span>
                                            </span>
                                        </article>
                                    @empty
                                        <p class="py-4 text-center text-sm text-[#607985]">{{ __('messages.no_notifications') }}</p>
                                    @endforelse
                                </div>
                                <a href="{{ route('account.activity', ['lang' => app()->getLocale()]) }}" class="mt-3 block border-t border-[#e4e9e7] pt-3 text-center text-base font-semibold text-[#e76f51]">{{ __('messages.view_all') }}</a>
                            </section>
                        </div>
                        <div class="relative">
                            <button type="button" class="account-header-control flex h-9 items-center gap-2 rounded-lg px-1.5 text-left text-[#607985] sm:px-2" aria-label="{{ __('messages.settings') }}" aria-controls="account-profile-menu" aria-expanded="false" data-account-popover-toggle="account-profile-menu">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#173042] text-xs font-bold text-white">
                                    @if (auth()->user()->profile_photo_path)
                                        <img src="{{ auth()->user()->profilePhotoUrl() }}" alt="" class="h-full w-full object-cover">
                                    @else
                                        {{ str(auth()->user()->name)->substr(0, 1)->upper() }}
                                    @endif
                                </span>
                                <span class="hidden max-w-32 truncate text-xs font-semibold sm:block">{{ auth()->user()->name }}</span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="hidden h-3.5 w-3.5 text-[#607985] sm:block" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <section id="account-profile-menu" class="absolute right-0 top-full z-50 mt-2 hidden w-64 border border-[#dbe3e5] bg-white p-3 shadow-xl" aria-label="{{ __('messages.settings') }}" data-account-popover>
                                <div class="grid gap-1 border-b border-[#e4e9e7] px-2 pb-3">
                                    <p class="truncate text-sm font-bold">{{ auth()->user()->name }}</p>
                                    <p class="truncate text-xs text-[#607985]">{{ auth()->user()->email }}</p>
                                </div>
                                <a href="{{ route('settings', ['lang' => app()->getLocale()]) }}" class="mt-2 block px-2 py-2 text-sm font-semibold text-[#607985] hover:bg-[#f7f8f6] hover:text-[#173042]">{{ __('messages.settings') }}</a>
                                <form action="{{ route('logout') }}" method="POST" class="mt-1">
                                    @csrf
                                    <button type="submit" class="w-full px-2 py-2 text-left text-sm font-semibold text-[#607985] hover:bg-[#fff1ed] hover:text-[#e76f51]">{{ __('messages.logout') }}</button>
                                </form>
                            </section>
                        </div>
                    </div>
                </div>
            </header>
            <main class="min-h-[calc(100vh-73px)]">{{ $slot }}</main>
        </div>
        <div data-discover-mobile-search class="fixed inset-0 z-[100] hidden flex-col bg-white text-[#173042] dark:bg-[#102936] dark:text-white" aria-hidden="true">
            <div class="flex items-center gap-3 border-b border-[#dbe3e5] px-4 py-3 dark:border-white/15">
                <button type="button" data-mobile-search-close class="flex h-10 w-10 shrink-0 items-center justify-center text-[#173042] dark:text-white" aria-label="{{ __('messages.agency_search_back') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg>
                </button>
                <input data-mobile-search-input type="text" role="searchbox" class="min-w-0 flex-1 border-0 bg-transparent py-2 text-base outline-none placeholder:text-[#9aadb2]" placeholder="{{ __('messages.search_agencies_or_destinations') }}" aria-label="{{ __('messages.search_agencies_or_destinations') }}" autocomplete="off">
            </div>
            <div data-mobile-search-filters role="group" aria-label="{{ __('messages.search_filter_label') }}" class="hidden grid grid-cols-3 border-b border-[#dbe3e5] px-2 dark:border-white/15">
                <button type="button" data-search-filter="all" aria-pressed="{{ request('type', 'all') === 'all' ? 'true' : 'false' }}" class="border-b-2 px-2 py-3 text-sm {{ request('type', 'all') === 'all' ? 'border-[#e76f51] font-semibold text-[#173042] dark:text-white' : 'border-transparent font-medium text-[#607985] dark:text-white/70' }}">{{ __('messages.search_filter_all') }}</button>
                <button type="button" data-search-filter="agencies" aria-pressed="{{ request('type', 'all') === 'agencies' ? 'true' : 'false' }}" class="border-b-2 px-2 py-3 text-sm {{ request('type', 'all') === 'agencies' ? 'border-[#e76f51] font-semibold text-[#173042] dark:text-white' : 'border-transparent font-medium text-[#607985] dark:text-white/70' }}">{{ __('messages.search_filter_agencies') }}</button>
                <button type="button" data-search-filter="packages" aria-pressed="{{ request('type', 'all') === 'packages' ? 'true' : 'false' }}" class="border-b-2 px-2 py-3 text-sm {{ request('type', 'all') === 'packages' ? 'border-[#e76f51] font-semibold text-[#173042] dark:text-white' : 'border-transparent font-medium text-[#607985] dark:text-white/70' }}">{{ __('messages.search_filter_packages') }}</button>
            </div>
            <div class="min-h-0 flex-1 overflow-y-auto px-4 py-3">
                <div data-mobile-recent-searches>
                    <div class="mb-4 flex items-center justify-between gap-4">
                        <h2 class="text-sm font-bold">{{ __('messages.agency_recent_searches') }}</h2>
                        <button type="button" data-mobile-search-clear-all class="text-sm font-semibold text-[#e76f51]">{{ __('messages.agency_recent_clear_all') }}</button>
                    </div>
                    <p data-mobile-recent-empty class="hidden text-sm text-[#607985] dark:text-white/70">{{ __('messages.agency_recent_empty') }}</p>
                    <ul data-mobile-recent-list class="grid gap-1"></ul>
                </div>
                <div data-mobile-search-results class="hidden" aria-live="polite"></div>
            </div>
        </div>
    </div>
    <script>
        const accountShell = document.querySelector('[data-account-shell]');
        const accountAgencySearch = document.querySelector('[data-account-main] header form[action*="/account/discover"]');
        const discoverSearchPage = document.querySelector('[data-discover-page]');
        if (accountAgencySearch) {
            accountAgencySearch.dataset.agencySearch = 'true';
            accountAgencySearch.dataset.searchUrl = @json(route('discover.search', ['lang' => app()->getLocale()]));
            accountAgencySearch.dataset.searchLoading = @json(__('messages.agency_search_loading'));
            accountAgencySearch.dataset.searchEmpty = @json(__('messages.agency_search_empty'));
            accountAgencySearch.dataset.searchError = @json(__('messages.agency_search_error'));
            accountAgencySearch.dataset.savedLabel = @json(__('messages.agency_saved'));
            accountAgencySearch.dataset.searchResults = @json(__('messages.agency_search_results'));
            accountAgencySearch.dataset.searchNoResults = @json(__('messages.agency_search_no_results'));
            accountAgencySearch.dataset.searchClear = @json(__('messages.agency_search_clear'));
            accountAgencySearch.dataset.recentRemove = @json(__('messages.agency_recent_remove'));
            accountAgencySearch.dataset.searchPrompt = @json(__('messages.agency_search_prompt'));
            accountAgencySearch.dataset.filterLabel = @json(__('messages.search_filter_label'));
            accountAgencySearch.dataset.filterAll = @json(__('messages.search_filter_all'));
            accountAgencySearch.dataset.filterAgencies = @json(__('messages.search_filter_agencies'));
            accountAgencySearch.dataset.filterPackages = @json(__('messages.search_filter_packages'));
            const accountAgencySearchInput = accountAgencySearch.querySelector('input[name="search"]');
            accountAgencySearchInput.value = new URLSearchParams(window.location.search).get('search') ?? '';
            accountAgencySearchInput.setAttribute('aria-label', @json(__('messages.search_agencies_or_destinations')));
            accountAgencySearchInput?.setAttribute('autocomplete', 'off');
            if (discoverSearchPage) {
                accountAgencySearchInput?.removeAttribute('aria-controls');
                accountAgencySearchInput?.removeAttribute('aria-expanded');
                accountAgencySearchInput?.removeAttribute('aria-autocomplete');
            } else {
                accountAgencySearchInput?.setAttribute('aria-controls', 'account-agency-search-results');
                accountAgencySearchInput?.setAttribute('aria-expanded', 'false');
                accountAgencySearchInput?.setAttribute('aria-autocomplete', 'list');
            }
        }
        const accountProfileLink = Array.from(document.querySelectorAll('[data-account-main] header a[aria-label]'))
            .find((link) => link.getAttribute('aria-label') === @json(__('messages.settings')));
        accountProfileLink?.setAttribute('data-account-profile-mobile', '');
        accountProfileLink?.classList.add('sm:hidden');
        const accountSidebar = document.querySelector('[data-account-sidebar]');
        const accountBackdrop = document.querySelector('[data-account-backdrop]');
        const setAccountMenu = (open) => { accountSidebar?.classList.toggle('-translate-x-full', !open); accountSidebar?.classList.toggle('translate-x-0', open); accountBackdrop?.classList.toggle('hidden', !open); accountBackdrop?.classList.toggle('opacity-0', !open); accountBackdrop?.classList.toggle('opacity-100', open); document.body.classList.toggle('overflow-hidden', open); };
        document.querySelector('[data-account-open]')?.addEventListener('click', () => setAccountMenu(true)); document.querySelector('[data-account-close]')?.addEventListener('click', () => setAccountMenu(false)); accountBackdrop?.addEventListener('click', () => setAccountMenu(false));
        const accountThemeKey = 'travelconnect-dashboard-theme';
        const accountThemeButton = document.querySelector('[data-account-theme]');
        const accountThemeIcon = accountThemeButton?.querySelector('svg');
        const applyAccountTheme = (dark) => {
            accountShell?.classList.toggle('dashboard-dark', dark);
            document.body.classList.toggle('dashboard-dark', dark);
            accountThemeButton?.setAttribute('aria-pressed', String(dark));
            if (accountThemeIcon) {
                accountThemeIcon.innerHTML = dark
                    ? '<path d="M12 3v2M12 19v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M3 12h2M19 12h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4"></path><circle cx="12" cy="12" r="3"></circle>'
                    : '<path d="M20.5 15.2A8.5 8.5 0 0 1 8.8 3.5 8.5 8.5 0 1 0 20.5 15.2Z"></path>';
            }
        };
        applyAccountTheme(localStorage.getItem(accountThemeKey) === 'dark');
        accountThemeButton?.addEventListener('click', () => {
            const dark = !accountShell?.classList.contains('dashboard-dark');
            applyAccountTheme(dark);
            localStorage.setItem(accountThemeKey, dark ? 'dark' : 'light');
        });
        const accountCollapseKey = 'travelconnect-account-collapsed'; const setCollapsed = (collapsed) => { accountShell?.classList.toggle('account-collapsed', collapsed); localStorage.setItem(accountCollapseKey, collapsed ? 'true' : 'false'); }; setCollapsed(localStorage.getItem(accountCollapseKey) === 'true'); document.querySelector('[data-account-collapse]')?.addEventListener('click', () => setCollapsed(true)); document.querySelector('[data-account-expand]')?.addEventListener('click', () => setCollapsed(false));
            const profileTrigger = document.querySelector('[data-profile-trigger]'); const profileDropdown = document.querySelector('[data-profile-dropdown]'); profileTrigger?.addEventListener('click', () => { const open = profileTrigger.getAttribute('aria-expanded') === 'true'; profileTrigger.setAttribute('aria-expanded', String(!open)); profileDropdown?.classList.toggle('hidden', open); }); document.addEventListener('click', (event) => { if (!event.target.closest('[data-profile-menu]')) { profileTrigger?.setAttribute('aria-expanded', 'false'); profileDropdown?.classList.add('hidden'); } });
    </script>
    <script>
        const accountThemeToggle = document.querySelector('[data-account-theme]');
        accountThemeToggle?.setAttribute('aria-pressed', String(document.body.classList.contains('dashboard-dark')));
        const accountPopoverToggles = Array.from(document.querySelectorAll('[data-account-popover-toggle]'));
        const closeAccountPopovers = (except = null) => {
            accountPopoverToggles.forEach((toggle) => {
                if (toggle === except) return;
                document.getElementById(toggle.dataset.accountPopoverToggle)?.classList.add('hidden');
                toggle.setAttribute('aria-expanded', 'false');
            });
        };
        accountPopoverToggles.forEach((toggle) => {
            toggle.addEventListener('click', () => {
                const popover = document.getElementById(toggle.dataset.accountPopoverToggle);
                const isOpen = toggle.getAttribute('aria-expanded') === 'true';
                closeAccountPopovers(toggle);
                popover?.classList.toggle('hidden', isOpen);
                toggle.setAttribute('aria-expanded', String(!isOpen));
            });
        });
        document.addEventListener('click', (event) => {
            if (event.target instanceof Element && !event.target.closest('[data-account-popover-toggle], [data-account-popover]')) {
                closeAccountPopovers();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                const openToggle = accountPopoverToggles.find((toggle) => toggle.getAttribute('aria-expanded') === 'true');
                closeAccountPopovers();
                openToggle?.focus();
            }
        });
    </script>
</x-auth-layout>
@endif
