<span {{ $attributes->merge(['class' => 'relative inline-grid shrink-0 place-items-center overflow-hidden rounded-full bg-[#173042]']) }} data-tc-guide-avatar>
    <svg viewBox="0 0 64 64" class="absolute inset-0 h-full w-full" aria-hidden="true">
        <circle cx="32" cy="32" r="32" fill="#173042" />
        <path d="M32 9v7" stroke="#f3f6f5" stroke-linecap="round" stroke-width="4" />
        <circle cx="32" cy="7" r="4" fill="#e76f51" />
        <rect x="12" y="18" width="40" height="32" rx="10" fill="#f3f6f5" />
        <circle cx="24" cy="32" r="4" fill="#173042" />
        <circle cx="40" cy="32" r="4" fill="#173042" />
        <path d="M24 42h16" stroke="#173042" stroke-linecap="round" stroke-width="3" />
        <path d="M8 29h4m40 0h4" stroke="#e76f51" stroke-linecap="round" stroke-width="4" />
    </svg>
    <img data-tc-guide-avatar-image src="{{ asset('images/tc-guide-bot.jpeg') }}" alt="" class="absolute inset-0 h-full w-full rounded-full object-cover opacity-0 transition-opacity duration-200">
</span>