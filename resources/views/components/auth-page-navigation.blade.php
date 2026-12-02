<div class="mb-10 flex items-center justify-between gap-4">
    <div class="flex items-center gap-3 text-lg font-semibold tracking-tight lg:hidden">
        <x-brand-logo class="h-8 w-auto sm:h-10" />
        <span>Travel<span class="font-normal text-[#e76f51]">Connect</span></span>
    </div>
    <a href="{{ route('home', ['lang' => app()->getLocale()]) }}" class="inline-flex items-center gap-2 text-sm font-semibold text-[#607985] hover:text-[#173042] lg:hidden">
        {{ __('messages.home') }}
    </a>
    <a href="{{ route('home', ['lang' => app()->getLocale()]) }}" aria-label="{{ __('messages.home') }}" class="hidden items-center gap-2 text-sm font-semibold text-[#607985] hover:text-[#173042] lg:ml-auto lg:inline-flex">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7"/></svg>
        <span>{{ __('messages.home') }}</span>
    </a>
</div>
