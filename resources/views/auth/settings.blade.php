@php
    $phoneCountries = collect(\App\Support\PhoneCountries::all())
        ->sortBy(fn (array $country): string => app()->getLocale() === 'fr' ? $country['name_fr'] : $country['name'])
        ->all();
    $phoneCountryCode = old('phone_country', \App\Support\PhoneCountries::countryForNumber(auth()->user()->phone));
    if (! \App\Support\PhoneCountries::find($phoneCountryCode)) {
        $phoneCountryCode = 'CM';
    }
    $selectedPhoneCountry = \App\Support\PhoneCountries::find($phoneCountryCode);
    $phoneNumber = old('phone_number', \App\Support\PhoneCountries::nationalNumber(auth()->user()->phone, $phoneCountryCode));
    $phoneExample = \App\Support\PhoneCountries::exampleNumber($phoneCountryCode);
    $activeSettingsTab = $errors->has('password') || session()->has('password_status')
        ? 'security'
        : ($errors->has('profile_photo') ? 'photo' : 'profile');
@endphp

<x-account-shell title="{{ __('messages.settings') }} | TravelConnect">
    <main data-account-settings class="min-h-screen bg-[#f7f8f6] px-5 py-8 text-[#173042] sm:px-8 lg:px-10 lg:py-10">
        <div class="mx-auto max-w-5xl">
            <header class="grid gap-4 border-b border-[#e4e9e7] pb-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center lg:gap-5">
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.account') }}</p>
                    <h1 class="mt-2 font-serif text-3xl tracking-tight sm:text-4xl">{{ __('messages.settings') }}</h1>
                    <p class="mt-3 text-sm text-[#607985]">{{ __('messages.settings_intro') }}</p>
                </div>
                <a href="{{ route('dashboard', ['lang' => app()->getLocale()]) }}" class="w-fit max-w-full break-words text-sm font-bold text-[#e76f51] underline underline-offset-4 lg:justify-self-end">{{ __('messages.back_to_dashboard') }}</a>
            </header>

            @if (session('status') || session('password_status'))
                <p role="status" class="mt-5 border border-[#b8dfd1] bg-[#edf8f3] px-4 py-3 text-sm font-semibold text-[#247b5d]">
                    {{ session('password_status') ?? session('status') }}
                </p>
            @endif

            <div class="mt-7 grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
                <nav data-settings-tablist role="tablist" aria-label="{{ __('messages.settings') }}" aria-orientation="horizontal" class="grid grid-cols-2 border-b border-[#dbe3e5] bg-white sm:grid-cols-4 lg:h-fit lg:grid-cols-1 lg:border-b-0 lg:border-l">
                    <button type="button" id="settings-tab-profile" role="tab" aria-controls="settings-panel-profile" aria-selected="{{ $activeSettingsTab === 'profile' ? 'true' : 'false' }}" tabindex="{{ $activeSettingsTab === 'profile' ? '0' : '-1' }}" data-settings-tab="profile" class="border-b-2 px-2 py-3 text-center text-xs font-semibold transition sm:px-4 sm:text-sm lg:border-b-0 lg:border-l-2 lg:py-4 lg:text-left {{ $activeSettingsTab === 'profile' ? 'border-[#e76f51] text-[#173042]' : 'border-transparent text-[#607985] hover:bg-[#f7f8f6]' }}">
                        {{ __('messages.profile_information') }}
                    </button>
                    <button type="button" id="settings-tab-photo" role="tab" aria-controls="settings-panel-photo" aria-selected="{{ $activeSettingsTab === 'photo' ? 'true' : 'false' }}" tabindex="{{ $activeSettingsTab === 'photo' ? '0' : '-1' }}" data-settings-tab="photo" class="border-b-2 px-2 py-3 text-center text-xs font-semibold transition sm:px-4 sm:text-sm lg:border-b-0 lg:border-l-2 lg:py-4 lg:text-left {{ $activeSettingsTab === 'photo' ? 'border-[#e76f51] text-[#173042]' : 'border-transparent text-[#607985] hover:bg-[#f7f8f6]' }}">
                        {{ __('messages.profile_photo') }}
                    </button>
                    <button type="button" id="settings-tab-security" role="tab" aria-controls="settings-panel-security" aria-selected="{{ $activeSettingsTab === 'security' ? 'true' : 'false' }}" tabindex="{{ $activeSettingsTab === 'security' ? '0' : '-1' }}" data-settings-tab="security" class="border-b-2 px-2 py-3 text-center text-xs font-semibold transition sm:px-4 sm:text-sm lg:border-b-0 lg:border-l-2 lg:py-4 lg:text-left {{ $activeSettingsTab === 'security' ? 'border-[#e76f51] text-[#173042]' : 'border-transparent text-[#607985] hover:bg-[#f7f8f6]' }}">
                        {{ __('messages.password_security') }}
                    </button>
                    <button type="button" id="settings-tab-help" role="tab" aria-controls="settings-panel-help" aria-selected="false" tabindex="-1" data-settings-tab="help" class="border-b-2 px-2 py-3 text-center text-xs font-semibold transition sm:px-4 sm:text-sm lg:border-b-0 lg:border-l-2 lg:py-4 lg:text-left border-transparent text-[#607985] hover:bg-[#f7f8f6]">
                        {{ __('messages.help_information') }}
                    </button>
                </nav>

                <div class="min-w-0">
                    <section id="settings-panel-profile" role="tabpanel" aria-labelledby="settings-tab-profile" tabindex="0" data-settings-panel="profile" class="{{ $activeSettingsTab === 'profile' ? '' : 'hidden' }} border border-[#e4e9e7] bg-white p-5 sm:p-8">
                        <h2 class="text-lg font-bold">{{ __('messages.profile_information') }}</h2>
                        <form action="{{ route('settings.profile') }}" method="POST" class="mt-6 grid gap-5">
                            @csrf
                            @method('PUT')
                            <label class="grid gap-2 text-sm font-semibold">
                                {{ __('messages.full_name') }}
                                <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required class="border border-[#d7e0e1] px-4 py-3 font-normal outline-none focus:border-[#e76f51]">
                                @error('name')
                                    <span class="text-sm font-medium text-red-700">{{ $message }}</span>
                                @enderror
                            </label>
                            @if (auth()->user()->isTraveler())
                                <label class="grid gap-2 text-sm font-semibold">
                                    {{ __('messages.traveler_profile_category') }}
                                    <select name="profile_category" class="border border-[#d7e0e1] bg-white px-4 py-3 font-normal outline-none focus:border-[#e76f51]">
                                        <option value="">{{ __('messages.select_profile_category') }}</option>
                                        @foreach (\App\Enums\TravelerProfileCategory::cases() as $category)
                                            <option value="{{ $category->value }}" @selected(old('profile_category', auth()->user()->profile_category) === $category->value)>
                                                {{ __('messages.traveler_profile_categories.'.$category->value) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <span class="text-xs font-normal text-[#607985]">{{ __('messages.traveler_profile_category_hint') }}</span>
                                    @error('profile_category')
                                        <span class="text-sm font-medium text-red-700">{{ $message }}</span>
                                    @enderror
                                </label>
                            @endif
                            <label class="grid gap-2 text-sm font-semibold">
                                {{ __('messages.email_address') }}
                                <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required class="border border-[#d7e0e1] px-4 py-3 font-normal outline-none focus:border-[#e76f51]">
                                @error('email')
                                    <span class="text-sm font-medium text-red-700">{{ $message }}</span>
                                @enderror
                            </label>
                            <div class="grid gap-2 text-sm font-semibold">
                                {{ __('messages.phone') }}
                                <div class="flex border border-[#d7e0e1] focus-within:border-[#e76f51]">
                                    <div class="relative flex shrink-0 items-center gap-2 border-r border-[#d7e0e1] px-3">
                                        <span data-phone-country-flag aria-hidden="true" class="text-lg"></span>
                                        <span data-phone-country-dial>{{ $selectedPhoneCountry['dial_code'] }}</span>
                                        <svg viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 text-[#607985]" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                                        <select
                                            id="phone_country"
                                            name="phone_country"
                                            data-phone-country
                                            aria-label="{{ __('messages.phone_country') }}"
                                            class="absolute inset-0 h-full w-full cursor-pointer opacity-0"
                                        >
                                            @foreach ($phoneCountries as $countryCode => $country)
                                                <option
                                                    value="{{ $countryCode }}"
                                                    data-dial-code="{{ $country['dial_code'] }}"
                                                    data-country-name="{{ app()->getLocale() === 'fr' ? $country['name_fr'] : $country['name'] }}"
                                                    data-phone-example="{{ \App\Support\PhoneCountries::exampleNumber($countryCode) }}"
                                                    @selected($phoneCountryCode === $countryCode)
                                                >
                                                    {{ app()->getLocale() === 'fr' ? $country['name_fr'] : $country['name'] }} ({{ $country['dial_code'] }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <input
                                        id="phone_number"
                                        type="tel"
                                        name="phone_number"
                                        value="{{ $phoneNumber }}"
                                        inputmode="numeric"
                                        autocomplete="tel-national"
                                        data-phone-number
                                        maxlength="30"
                                        placeholder="{{ __('messages.phone_number_placeholder', ['example' => $phoneExample]) }}"
                                        data-phone-example-template="{{ __('messages.phone_number_placeholder', ['example' => '__EXAMPLE__']) }}"
                                        aria-describedby="phone-number-hint phone-number-error"
                                        class="min-w-0 flex-1 border-0 bg-transparent px-4 py-3 font-normal outline-none"
                                    >
                                </div>
                                <span id="phone-number-hint" class="text-xs font-normal text-[#607985]">{{ __('messages.phone_number_hint') }}</span>
                                <span id="phone-number-error" class="text-sm font-medium text-red-700" role="alert" @if (! $errors->has('phone_number') && ! $errors->has('phone_country')) hidden @endif>
                                    {{ $errors->first('phone_number') ?: $errors->first('phone_country') }}
                                </span>
                                @error('phone')
                                    <span class="text-sm font-medium text-red-700">{{ $message }}</span>
                                @enderror
                            </div>
                            <button type="submit" class="w-fit bg-[#173042] px-5 py-3 text-sm font-bold text-white">{{ __('messages.save_changes') }}</button>
                        </form>
                    </section>

                    <section id="settings-panel-photo" role="tabpanel" aria-labelledby="settings-tab-photo" tabindex="0" data-settings-panel="photo" class="{{ $activeSettingsTab === 'photo' ? '' : 'hidden' }} border border-[#e4e9e7] bg-white p-5 sm:p-8">
                        <div class="flex items-center gap-4">
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#173042] text-xl font-bold text-white">
                                @if (auth()->user()->profile_photo_path)
                                    <img src="{{ auth()->user()->profilePhotoUrl() }}" alt="{{ auth()->user()->name }}" class="h-full w-full object-cover">
                                @else
                                    {{ str(auth()->user()->name)->substr(0, 1)->upper() }}
                                @endif
                            </div>
                            <div>
                                <h2 class="text-lg font-bold">{{ __('messages.profile_photo') }}</h2>
                                <p class="mt-1 text-sm text-[#607985]">{{ __('messages.profile_photo_hint') }}</p>
                            </div>
                        </div>
                        <form action="{{ route('settings.profile-photo') }}" method="POST" enctype="multipart/form-data" class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-end">
                            @csrf
                            <label class="flex-1 text-sm font-semibold">
                                {{ __('messages.choose_photo') }}
                                <input
                                    type="file"
                                    name="profile_photo"
                                    accept="image/*"
                                    required
                                    data-max-file-size-bytes="5242880"
                                    data-file-size-message="{{ __('messages.image_upload_too_large', ['size' => 5]) }}"
                                    data-file-size-error-id="profile-photo-size-error"
                                    aria-describedby="profile-photo-size-hint profile-photo-size-error"
                                    class="mt-2 block w-full border border-[#d7e0e1] bg-white p-2 text-sm"
                                >
                                <span id="profile-photo-size-hint" class="mt-1 block text-xs font-normal text-[#607985]">{{ __('messages.image_upload_size_limit', ['size' => 5]) }}</span>
                                <span id="profile-photo-size-error" class="mt-1 block text-sm font-medium text-red-700" role="alert" @if (! $errors->has('profile_photo')) hidden @endif>{{ $errors->first('profile_photo') }}</span>
                            </label>
                            <button type="submit" class="bg-[#e76f51] px-5 py-3 text-sm font-bold text-white">{{ __('messages.upload_photo') }}</button>
                        </form>
                    </section>

                    <section id="settings-panel-security" role="tabpanel" aria-labelledby="settings-tab-security" tabindex="0" data-settings-panel="security" class="{{ $activeSettingsTab === 'security' ? '' : 'hidden' }} border border-[#e4e9e7] bg-white p-5 sm:p-8">
                        <h2 class="text-lg font-bold">{{ __('messages.update_password') }}</h2>
                        @if ($errors->has('password'))
                            <p class="mt-3 text-sm font-semibold text-[#b42318]">{{ $errors->first('password') }}</p>
                        @endif
                        <form action="{{ route('settings.password') }}" method="POST" class="mt-6 grid gap-5">
                            @csrf
                            @method('PUT')
                            <label class="grid gap-2 text-sm font-semibold" for="password">
                                {{ __('messages.new_password') }}
                                <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required class="border border-[#d7e0e1] px-4 py-3 font-normal outline-none focus:border-[#e76f51]">
                            </label>
                            <label class="grid gap-2 text-sm font-semibold" for="password_confirmation">
                                {{ __('messages.confirm_password') }}
                                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required class="border border-[#d7e0e1] px-4 py-3 font-normal outline-none focus:border-[#e76f51]">
                            </label>
                            <button type="submit" class="w-fit bg-[#173042] px-5 py-3 text-sm font-bold text-white">{{ __('messages.save_new_password') }}</button>
                        </form>
                    </section>

                    <section id="settings-panel-help" role="tabpanel" aria-labelledby="settings-tab-help" tabindex="0" data-settings-panel="help" class="hidden border border-[#e4e9e7] bg-white p-5 sm:p-8">
                        <h2 class="text-lg font-bold">{{ __('messages.help_information') }}</h2>
                        <nav aria-label="{{ __('messages.help_information') }}" class="mt-6 grid gap-3 sm:grid-cols-2">
                            <a data-settings-help-link href="{{ route('faq') }}" class="flex items-center justify-between gap-4 border border-[#dbe3e5] bg-white px-4 py-4 text-sm font-semibold text-[#607985] transition hover:border-[#e76f51] hover:bg-[#f7f8f6] hover:text-[#173042]">
                                <span>{{ __('messages.help_faq') }}</span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                            <a data-settings-help-link href="{{ route('how-it-works') }}" class="flex items-center justify-between gap-4 border border-[#dbe3e5] bg-white px-4 py-4 text-sm font-semibold text-[#607985] transition hover:border-[#e76f51] hover:bg-[#f7f8f6] hover:text-[#173042]">
                                <span>{{ __('messages.how_it_works') }}</span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                            <a data-settings-help-link href="{{ route('contact') }}" class="flex items-center justify-between gap-4 border border-[#dbe3e5] bg-white px-4 py-4 text-sm font-semibold text-[#607985] transition hover:border-[#e76f51] hover:bg-[#f7f8f6] hover:text-[#173042]">
                                <span>{{ __('messages.contact_us') }}</span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                            <a data-settings-help-link href="{{ route('privacy') }}" class="flex items-center justify-between gap-4 border border-[#dbe3e5] bg-white px-4 py-4 text-sm font-semibold text-[#607985] transition hover:border-[#e76f51] hover:bg-[#f7f8f6] hover:text-[#173042]">
                                <span>{{ __('messages.privacy_policy') }}</span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                            <a data-settings-help-link href="{{ route('terms') }}" class="flex items-center justify-between gap-4 border border-[#dbe3e5] bg-white px-4 py-4 text-sm font-semibold text-[#607985] transition hover:border-[#e76f51] hover:bg-[#f7f8f6] hover:text-[#173042]">
                                <span>{{ __('messages.terms_of_use') }}</span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                            <a data-settings-help-link href="{{ route('accessibility') }}" class="flex items-center justify-between gap-4 border border-[#dbe3e5] bg-white px-4 py-4 text-sm font-semibold text-[#607985] transition hover:border-[#e76f51] hover:bg-[#f7f8f6] hover:text-[#173042]">
                                <span>{{ __('messages.accessibility') }}</span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                            <a data-settings-help-link href="{{ route('for-agencies') }}" class="flex items-center justify-between gap-4 border border-[#dbe3e5] bg-white px-4 py-4 text-sm font-semibold text-[#607985] transition hover:border-[#e76f51] hover:bg-[#f7f8f6] hover:text-[#173042]">
                                <span>{{ __('messages.for_agencies') }}</span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                        </nav>
                    </section>
                </div>
            </div>
        </div>
    </main>
</x-account-shell>
