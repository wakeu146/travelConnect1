<x-auth-layout title="{{ __('messages.email_verification_heading') }} | {{ __('messages.travelconnect') }}">
    <main class="flex min-h-screen items-center justify-center px-6 py-12">
        <section class="w-full max-w-lg border border-[#d7e0e1] bg-white p-8">
            <h1 class="font-serif text-3xl text-[#173042]">{{ __('messages.email_verification_heading') }}</h1>
            <p class="mt-4 text-sm leading-6 text-[#607985]">{{ __('messages.email_verification_notice') }}</p>

            @if ($verificationError)
                <p class="mt-5 border border-[#fda29b] bg-[#fef3f2] p-3 text-sm text-[#b42318]" role="alert">
                    {{ $verificationError }}
                </p>
            @endif

            @if ($verificationEmail)
                <p class="mt-4 text-sm font-semibold text-[#173042]">{{ $verificationEmail }}</p>
            @endif

            @if (session('status'))
                <p class="mt-5 border border-[#b8d7cc] bg-[#f1f8f5] p-3 text-sm text-[#315b4a]" role="status">
                    {{ session('status') }}
                </p>
            @endif

            @if ($verificationEmail)
                <form action="{{ route('verification.send') }}" method="POST" class="mt-6">
                    @csrf
                    <button type="submit" class="border border-[#173042] bg-[#173042] px-5 py-3 text-sm font-semibold text-white">
                        {{ __('messages.email_verification_resend') }}
                    </button>
                </form>
            @endif

            <a href="{{ route('login') }}" class="mt-6 inline-block text-sm font-semibold text-[#e76f51]">
                {{ __('messages.back_to_log_in') }}
            </a>
        </section>
    </main>
</x-auth-layout>
