<x-auth-layout title="{{ __('messages.login_confirmation_heading') }} | {{ __('messages.travelconnect') }}">
    <main class="flex min-h-screen items-center justify-center px-6 py-12">
        <section class="w-full max-w-lg border border-[#d7e0e1] bg-white p-8">
            <h1 class="font-serif text-3xl text-[#173042]">{{ __('messages.login_confirmation_heading') }}</h1>
            <p class="mt-4 text-sm leading-6 text-[#607985]">{{ __('messages.login_confirmation_notice') }}</p>
            <form action="{{ route('user-login.confirm.store', ['token' => $token]) }}" method="POST" class="mt-6">
                @csrf
                <button type="submit" class="border border-[#173042] bg-[#173042] px-5 py-3 text-sm font-semibold text-white">
                    {{ __('messages.login_confirmation_action') }}
                </button>
            </form>
            <a href="{{ route('login') }}" class="mt-6 inline-block text-sm font-semibold text-[#e76f51]">
                {{ __('messages.back_to_log_in') }}
            </a>
        </section>
    </main>
</x-auth-layout>
