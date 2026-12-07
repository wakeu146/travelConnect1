<x-auth-layout title="{{ __('messages.login_confirmation_heading') }} | {{ __('messages.travelconnect') }}">
    <main class="flex min-h-screen items-center justify-center px-6 py-12">
        <section class="w-full max-w-lg border border-[#d7e0e1] bg-white p-8">
            <h1 class="font-serif text-3xl text-[#173042]">{{ __('messages.login_confirmation_heading') }}</h1>
            <p class="mt-4 text-sm leading-6 text-[#607985]">{{ __('messages.login_confirmation_notice') }}</p>
            @if ($approved)
                <p class="mt-6 border border-[#b8d7cc] bg-[#f1f8f5] p-4 text-sm font-semibold text-[#315b4a]" role="status">
                    {{ __('messages.login_confirmation_approved') }}
                </p>
            @else
                <form action="{{ route('user-login.confirm.store', ['token' => $token]) }}" method="POST" class="mt-6">
                    @csrf
                    <button type="submit" data-loading-submit data-submit-loading-label="{{ __('messages.loading') }}" class="inline-flex items-center gap-2 border border-[#173042] bg-[#173042] px-5 py-3 text-sm font-semibold text-white">
                        <span data-submit-label>{{ __('messages.login_confirmation_action') }}</span>
                        <span data-submit-spinner class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span>
                    </button>
                </form>
            @endif
            <a href="{{ route('login') }}" class="mt-6 inline-block text-sm font-semibold text-[#e76f51]">
                {{ __('messages.back_to_log_in') }}
            </a>
        </section>
    </main>
</x-auth-layout>
