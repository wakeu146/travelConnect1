<x-auth-layout title="{{ __('messages.email_verification_heading') }} | {{ __('messages.travelconnect') }}">
    <main class="flex min-h-screen items-center justify-center px-6 py-12">
        <section class="w-full max-w-lg border border-[#d7e0e1] bg-white p-8">
            <h1 class="font-serif text-3xl text-[#173042]">{{ __('messages.email_verification_heading') }}</h1>
            <p class="mt-4 text-sm leading-6 text-[#607985]">{{ __('messages.email_verification_confirm_notice') }}</p>
            <form action="{{ $verificationUrl }}" method="POST" class="mt-6">
                @csrf
                <button type="submit" class="border border-[#173042] bg-[#173042] px-5 py-3 text-sm font-semibold text-white">
                    {{ __('messages.email_verification_action') }}
                </button>
            </form>
        </section>
    </main>
</x-auth-layout>
