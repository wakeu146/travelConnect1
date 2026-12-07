<x-auth-layout title="{{ __('messages.login') }} | {{ __('messages.travelconnect') }}">
    <main class="grid min-h-screen lg:grid-cols-2">
        <section class="relative hidden overflow-hidden bg-[#173042] lg:block">
            <img src="https://images.unsplash.com/photo-1500534623283-312aade485b7?auto=format&fit=crop&w=1400&q=85" alt="Sunlit coastal landscape" class="absolute inset-0 h-full w-full object-cover opacity-60">
            <div class="absolute inset-0 bg-[linear-gradient(145deg,rgba(16,39,54,.95),rgba(23,48,66,.35))]"></div>
            <div class="relative flex h-full flex-col justify-between p-12 text-white xl:p-16">
                <div class="flex items-center gap-3 text-lg font-semibold tracking-tight">
                    <x-brand-logo variant="dark" class="h-10 w-auto sm:h-12" />
                    <span>Travel<span class="font-normal text-[#f6c9bb]">Connect</span></span>
                </div>
                <div class="max-w-sm"><p class="text-xs font-bold uppercase tracking-[.2em] text-[#f6c9bb]">{{ __('messages.your_journeys_together') }}</p><h1 class="mt-5 font-serif text-5xl leading-tight">{{ __('messages.welcome_back') }}</h1></div>
                <p class="text-sm text-white/50">{{ __('messages.trusted_journeys_begin_here') }}</p>
            </div>
        </section>
        <section class="flex min-h-screen items-center justify-center px-6 py-12 sm:px-10">
            <div class="w-full max-w-md">
                <x-auth-page-navigation />
                <div class="border-b border-[#dbe3e5] pb-7"><p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.your_travelconnect_account') }}</p><h2 class="mt-3 font-serif text-4xl leading-tight tracking-tight">{{ __('messages.log_in_to_travelconnect') }}</h2><p class="mt-4 text-sm leading-6 text-[#607985]">{{ __('messages.continue_as_traveler') }}</p></div>
                    @if (session('status'))
                        <div class="mt-5 border border-[#b8d7cc] bg-[#f1f8f5] px-4 py-3 text-sm font-semibold text-[#315b4a]" role="status">{{ session('status') }}</div>
                    @endif
                    @if (session()->has('pending_user_login_challenge_id'))
                        <div
                            id="login-approval-status"
                            class="mt-5 border border-[#d7e0e1] bg-white p-4 text-sm text-[#607985]"
                            role="status"
                            aria-live="polite"
                            data-status-url="{{ route('user-login.approval-status') }}"
                            data-waiting-message="{{ __('messages.login_confirmation_waiting') }}"
                            data-retry-message="{{ __('messages.login_confirmation_check_retry') }}"
                            data-expired-message="{{ __('messages.login_confirmation_expired') }}"
                        >{{ __('messages.login_confirmation_waiting') }}</div>
                        <form id="complete-approved-login" action="{{ route('user-login.approval-complete') }}" method="POST" class="hidden">
                            @csrf
                        </form>
                        <script>
                            (() => {
                                const status = document.getElementById('login-approval-status');
                                const form = document.getElementById('complete-approved-login');

                                if (!status || !form) {
                                    return;
                                }

                                const checkApproval = async () => {
                                    try {
                                        const response = await fetch(status.dataset.statusUrl, {
                                            headers: { Accept: 'application/json' },
                                            cache: 'no-store',
                                            credentials: 'same-origin',
                                        });

                                        if (!response.ok) {
                                            status.textContent = status.dataset.retryMessage;
                                            window.setTimeout(checkApproval, 5000);
                                            return;
                                        }

                                        const result = await response.json();

                                        if (result.state === 'approved') {
                                            form.submit();
                                            return;
                                        }

                                        if (result.state === 'expired' || result.state === 'none') {
                                            status.textContent = status.dataset.expiredMessage;
                                            return;
                                        }

                                        status.textContent = status.dataset.waitingMessage;
                                        window.setTimeout(checkApproval, 3000);
                                    } catch {
                                        status.textContent = status.dataset.retryMessage;
                                        window.setTimeout(checkApproval, 5000);
                                    }
                                };

                                window.setTimeout(checkApproval, 2000);
                            })();
                        </script>
                    @endif
                    @if ($errors->any())
                        <div class="mt-5 flex items-center gap-3 rounded-xl border border-[#fda29b] bg-[#fef3f2] px-4 py-3 text-sm font-semibold text-[#b42318]" role="alert"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#f04438] text-xs text-white" aria-hidden="true">!</span><span>{{ $errors->first() }}</span></div>
                    @endif
                    <form action="{{ route('login.store') }}" method="POST" class="mt-8 grid gap-5">
                    @csrf
                    <label class="grid gap-2 text-sm font-semibold" for="email">{{ __('messages.email_address') }}<span class="relative"><svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-[#e76f51]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg><input id="email" type="email" name="email" autocomplete="email" required placeholder="{{ __('messages.you_example_com') }}" class="w-full rounded-xl border border-[#d7e0e1] bg-white py-3 pl-12 pr-4 font-normal outline-none transition placeholder:text-[#9aadb2] focus:border-[#e76f51] focus:ring-2 focus:ring-[#e76f51]/15"></span></label>
                    <label class="grid gap-2 text-sm font-semibold" for="password">{{ __('messages.password') }}<span class="relative"><svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-[#e76f51]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg><input id="password" type="password" name="password" autocomplete="current-password" required placeholder="{{ __('messages.enter_your_password') }}" class="w-full rounded-xl border border-[#d7e0e1] bg-white py-3 pl-12 pr-12 font-normal outline-none transition placeholder:text-[#9aadb2] focus:border-[#e76f51] focus:ring-2 focus:ring-[#e76f51]/15"><button type="button" data-password-toggle aria-label="{{ __('messages.show_password') }}" class="absolute right-3 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg text-[#78909c] hover:text-[#173042]"><svg data-password-icon viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg></button></span></label>
                    <div class="flex items-center justify-between gap-4 text-sm"><label class="flex items-center gap-2 font-normal text-[#607985]"><input type="checkbox" name="remember" class="h-4 w-4 rounded border-[#cbd9d8] accent-[#e76f51]">{{ __('messages.remember_me') }}</label><a href="{{ route('password.request', ['lang' => app()->getLocale()]) }}" class="flex items-center gap-1.5 font-semibold text-[#e76f51] hover:text-[#b94d35]"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>{{ __('messages.forgot_password') }}</a></div>
                    <button type="submit" data-loading-submit data-submit-loading-label="{{ __('messages.loading') }}" class="flex items-center justify-center gap-2 rounded-xl bg-[#e76f51] px-5 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#d95f42]"><span data-submit-label>{{ __('messages.login') }}</span><span data-submit-spinner class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span></button>
                </form>
                <div class="mt-6 flex items-center gap-4 text-xs uppercase tracking-[.15em] text-[#9aadb2]" aria-hidden="true"><span class="h-px flex-1 bg-[#dbe3e5]"></span><span>OR</span><span class="h-px flex-1 bg-[#dbe3e5]"></span></div>
                <a href="{{ route('google.redirect') }}" data-loading-link data-submit-loading-label="{{ __('messages.loading') }}" class="mt-4 flex items-center justify-center gap-3 rounded-xl border border-[#d7e0e1] bg-white px-5 py-3.5 text-sm font-bold text-[#173042] transition hover:border-[#b8c8cb] hover:bg-[#f8faf9] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#e76f51] focus-visible:ring-offset-2">
                    <svg class="h-5 w-5" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.8-.4-4.1H24v7.7h11c-.5 2.5-2 4.6-4.3 6.1v5h7c4.1-3.8 6.4-9.4 6.4-16.1z"/><path fill="#34A853" d="M24 44c5.9 0 10.9-2 14.5-5.4l-7-5c-1.9 1.3-4.4 2.1-7.5 2.1-5.8 0-10.7-3.9-12.5-9.1h-7.2v5.2C7.9 39 15.3 44 24 44z"/><path fill="#FBBC05" d="M11.5 26.6a12 12 0 0 1 0-7.2v-5.2H4.3a20 20 0 0 0 0 17.6l7.2-5.2z"/><path fill="#EA4335" d="M24 10.3c3.2 0 6 .1 8.2 2.4l6.1-6.1C34.6 3.1 29.9 1 24 1 15.3 1 7.9 6 4.3 14.2l7.2 5.2c1.8-5.2 6.7-9.1 12.5-9.1z"/></svg>
                    <span data-submit-label>Sign in with Google</span>
                    <span data-submit-spinner class="hidden h-4 w-4 animate-spin rounded-full border-2 border-[#d7e0e1] border-t-[#173042]" aria-hidden="true"></span>
                </a>
                <div class="mt-8 flex items-center gap-4 text-xs uppercase tracking-[.15em] text-[#9aadb2]"><span class="h-px flex-1 bg-[#dbe3e5]"></span><span>{{ __('messages.new_here') }}</span><span class="h-px flex-1 bg-[#dbe3e5]"></span></div>
                <p class="mt-5 text-center text-sm text-[#607985]"><a href="{{ route('register', ['lang' => app()->getLocale()]) }}" class="font-semibold text-[#e76f51] hover:text-[#b94d35]">{{ __('messages.create_your_travelconnect_account') }}</a></p>
            </div>
        </section>
    </main>
</x-auth-layout>
