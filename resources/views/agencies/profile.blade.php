<x-agency-shell>
    @php $agency = $agency ?? auth()->user()->agency; @endphp
    @php
        $requestedSettingsTab = old('settings_tab', session('active_settings_tab'));
        $activeSettingsTab = in_array($requestedSettingsTab, ['info', 'media', 'security', 'help'], true)
            ? $requestedSettingsTab
            : ($errors->has('password') || session()->has('password_status')
                ? 'security'
                : ($errors->has('profile_photo') || $errors->has('logo') || $errors->has('cover_image') || session()->has('profile_photo_updated')
                    ? 'media'
                    : 'info'));
    @endphp
    <div class="mx-auto min-w-0 w-full max-w-6xl">
            <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e76f51]">{{ __('messages.settings') }}</p>
                    <h1 class="mt-3 font-serif text-4xl tracking-tight">{{ $agency->company_name }}</h1>
                </div>
                <a href="{{ route('agency.dashboard', ['lang' => app()->getLocale()]) }}" class="inline-flex items-center justify-center border border-[#dbe3e5] px-4 py-2.5 text-sm font-semibold text-[#173042] hover:border-[#e76f51] hover:text-[#e76f51]">
                    {{ __('messages.back_to_dashboard') }}
                </a>
            </div>

            @if (session('status'))
                <div class="agency-panel mb-6 border px-4 py-3 text-sm font-medium shadow-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="agency-state-danger mb-6 border px-4 py-3 text-sm" role="alert" aria-labelledby="agency-profile-errors-title">
                    <h2 id="agency-profile-errors-title" class="font-bold">{{ __('messages.profile_validation_errors_title') }}</h2>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div data-account-settings class="mt-7 grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
                <nav data-settings-tablist role="tablist" aria-label="{{ __('messages.settings') }}" aria-orientation="horizontal" class="agency-panel grid grid-cols-2 border sm:grid-cols-4 lg:h-fit lg:grid-cols-1">
                    @foreach ([
                        'info' => __('messages.agency_info_tab'),
                        'media' => __('messages.media'),
                        'security' => __('messages.password_security'),
                        'help' => __('messages.help_information'),
                    ] as $tab => $label)
                        <button type="button" id="settings-tab-{{ $tab }}" role="tab" aria-controls="settings-panel-{{ $tab }}" aria-selected="{{ $activeSettingsTab === $tab ? 'true' : 'false' }}" tabindex="{{ $activeSettingsTab === $tab ? '0' : '-1' }}" data-settings-tab="{{ $tab }}" class="border-b-2 px-3 py-3 text-center text-xs font-semibold transition sm:px-4 sm:text-sm lg:border-b-0 lg:border-l-2 lg:py-4 lg:text-left {{ $activeSettingsTab === $tab ? 'border-[#e76f51] text-[#173042]' : 'border-transparent text-[#607985] hover:bg-[#f7f8f6]' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </nav>

                <div class="min-w-0">
            <form id="agency-profile-update" method="POST" action="{{ route('agency.settings.update', ['lang' => app()->getLocale()]) }}" enctype="multipart/form-data" class="min-w-0">
                @csrf
                @method('PUT')

                <section id="settings-panel-info" role="tabpanel" aria-labelledby="settings-tab-info" tabindex="0" data-settings-panel="info" class="{{ $activeSettingsTab === 'info' ? '' : 'hidden' }} grid min-w-0 w-full gap-8 lg:grid-cols-[1.2fr_.8fr]">
                <div class="min-w-0 space-y-6">
                    <div class="agency-panel border p-6 shadow-sm">
                        <h2 class="text-lg font-bold">{{ __('messages.agency_info_tab') }}</h2>
                        <p class="mt-2 text-xs leading-5 text-[#607985]">{{ __('messages.profile_help_text') }}</p>
                        <div class="mt-5 grid gap-5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="block text-sm font-semibold text-[#173042]">{{ __('messages.company_name') }}</label>
                                <input name="company_name" value="{{ old('company_name', $agency->company_name) }}" class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm outline-none focus:border-[#e76f51]" required>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-[#173042]">{{ __('messages.name') }}</label>
                                <input name="name" value="{{ old('name', $agency->owner->name) }}" class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm outline-none focus:border-[#e76f51]" required>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-[#173042]">{{ __('messages.email') }}</label>
                                <input type="email" name="email" value="{{ old('email', $agency->owner->email) }}" class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm outline-none focus:border-[#e76f51]" required>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-[#173042]">{{ __('messages.phone') }}</label>
                                <input name="phone" value="{{ old('phone', $agency->owner->phone) }}" placeholder="+237 6xx xxx xxx" pattern="^\+237\s?(\d[\s-]?){8}\d$" class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm outline-none focus:border-[#e76f51]">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-[#173042]">{{ __('messages.agency_phone') }}</label>
                                <input name="agency_phone" value="{{ old('agency_phone', $agency->phone) }}" placeholder="+237 6xx xxx xxx" pattern="^\+237\s?(\d[\s-]?){8}\d$" class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm outline-none focus:border-[#e76f51]">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-[#173042]">{{ __('messages.agency_email') }}</label>
                                <input type="email" name="agency_email" value="{{ old('agency_email', $agency->email) }}" class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm outline-none focus:border-[#e76f51]">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-sm font-semibold text-[#173042]">{{ __('messages.description') }}</label>
                                <textarea name="description" rows="5" class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm outline-none focus:border-[#e76f51]">{{ old('description', $agency->description) }}</textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-[#173042]">{{ __('messages.license_number') }}</label>
                                <input name="license_number" value="{{ old('license_number', $agency->license_number) }}" class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm outline-none focus:border-[#e76f51]">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-[#173042]">{{ __('messages.website') }}</label>
                                <input type="url" name="website" value="{{ old('website', $agency->website) }}" class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm outline-none focus:border-[#e76f51]">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-sm font-semibold text-[#173042]">{{ __('messages.agency_location') }}</label>
                                <input name="address" value="{{ old('address', $agency->address) }}" class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm outline-none focus:border-[#e76f51]">
                            </div>
                        </div>
                    </div>

                    <div class="agency-panel border p-6 shadow-sm">
                        @php
                            $selectedCountryIds = collect(old('countries', $agency->countries->modelKeys()))
                                ->map(fn ($countryId) => (int) $countryId)
                                ->all();
                        @endphp
                        <details data-destination-picker class="group">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 [&::-webkit-details-marker]:hidden">
                                <span>
                                    <span class="block text-lg font-bold">{{ __('messages.destinations') }}</span>
                                    <span data-destination-selected-count class="agency-text-subtle mt-1 block text-sm">{{ __('messages.destinations_selected', ['count' => count($selectedCountryIds)]) }}</span>
                                </span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0 transition-transform group-open:rotate-180" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </summary>
                            <div class="mt-4">
                                <input type="search" data-destination-filter placeholder="{{ __('messages.search_destination_or_agency') }}" class="mb-3 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-2.5 text-sm outline-none focus:border-[#e76f51]">
                            </div>
                            <div class="mt-2 grid max-h-72 gap-3 overflow-y-auto sm:grid-cols-2" data-destination-list>
                                @foreach ($countries->sortBy('name') as $country)
                                    <label class="agency-panel-muted destination-option flex items-center gap-3 border border-[#dbe3e5] px-3 py-2 text-sm" data-destination-name="{{ strtolower($country->name) }}">
                                        <input type="checkbox" name="countries[]" value="{{ $country->id }}" {{ in_array($country->id, $selectedCountryIds, true) ? 'checked' : '' }}>
                                        <span>{{ $country->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </details>
                    </div>

                    <details data-agency-profile-services class="agency-panel group border p-6">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 [&::-webkit-details-marker]:hidden">
                            <span class="text-lg font-bold">{{ __('messages.services') }}</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5 shrink-0 transition-transform group-open:rotate-180" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <div class="mt-4 grid gap-3 border-t agency-divider pt-4 sm:grid-cols-2">
                            @foreach ($services as $service)
                                <label class="agency-panel-muted flex items-center gap-3 border border-[#dbe3e5] px-3 py-2 text-sm">
                                    <input type="checkbox" name="services[]" value="{{ $service->id }}" {{ $agency->services->contains($service->id) ? 'checked' : '' }}>
                                    <span>{{ $service->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </details>
                </div>

                <div class="min-w-0 space-y-6">
                    <div class="agency-panel border p-6 shadow-sm">
                        <h2 class="text-lg font-bold">{{ __('messages.verification_documents') }}</h2>
                        <p class="mt-2 text-xs leading-5 text-[#607985]">{{ __('messages.verification_help_text') }}</p>

                        @if ($verificationRejectionCount >= 2)
                            <p class="mt-4 border border-rose-300 bg-rose-50 p-4 text-sm leading-6 text-rose-800">{{ __('messages.verification_resubmission_limit_reached') }}</p>
                        @elseif ($agency->verification_status->value === 'verified')
                            <p class="mt-4 border border-emerald-300 bg-emerald-50 p-4 text-sm leading-6 text-emerald-800">{{ __('messages.verification_already_approved') }}</p>
                        @elseif ($latestVerificationDocument && $agency->verification_status->value === 'pending')
                            <div class="mt-4 border border-[#dbe3e5] bg-[#f7f8f6] p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold text-[#173042]">{{ __('messages.document_review_status') }}</p>
                                        <p class="mt-1 text-xs text-[#607985]">{{ $latestVerificationDocument->uploaded_at?->translatedFormat('d M Y') }}</p>
                                    </div>
                                    <x-agency.status-badge :label="__('messages.document_status_'.($latestVerificationDocument->status->value ?? $latestVerificationDocument->status))" :tone="($latestVerificationDocument->status->value ?? $latestVerificationDocument->status) === 'approved' ? 'success' : (($latestVerificationDocument->status->value ?? $latestVerificationDocument->status) === 'rejected' ? 'danger' : 'warning')" />
                                </div>

                                @if ($latestVerificationDocument->canBeModified())
                                    <div class="mt-4 space-y-3">
                                        <div>
                                            <label class="block text-sm font-semibold text-[#173042]">{{ __('messages.verification_bundle') }}</label>
                                        </div>
                                        <div>
                                            <label for="agency-verification-document-replacement" class="flex min-h-11 cursor-pointer items-center text-sm font-semibold text-[#173042]">{{ __('messages.choose_document') }}</label>
                                            <input id="agency-verification-document-replacement" form="agency-document-update" type="file" name="document" accept="application/pdf" class="mt-2 block min-h-11 w-full text-sm text-[#607985] file:mr-4 file:border-0 file:bg-[#f1f6f4] file:px-4 file:py-3 file:text-sm file:font-semibold file:text-[#173042]" required>
                                        </div>
                                        <div class="flex flex-wrap gap-3">
                                            <button type="submit" form="agency-document-update" class="inline-flex items-center justify-center border border-[#173042] bg-[#173042] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#0f2431]">{{ __('messages.replace_verification_bundle') }}</button>
                                            <button type="submit" form="agency-document-delete-{{ $latestVerificationDocument->id }}" data-document-delete-icon class="delete-icon-button" aria-label="{{ __('messages.delete_verification_document') }}" title="{{ __('messages.delete_verification_document') }}">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M5 7l1 14h12l1-14M9 7V4h6v3"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                @else
                                    <p class="mt-3 text-xs leading-5 text-[#607985]">{{ __('messages.document_submission_locked') }}</p>
                                @endif
                            </div>
                        @else
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label class="block text-sm font-semibold text-[#173042]">{{ __('messages.verification_bundle') }}</label>
                                </div>
                                <div>
                                    <label for="agency-verification-document" class="flex min-h-11 cursor-pointer items-center text-sm font-semibold text-[#173042]">{{ __('messages.choose_document') }}</label>
                                    <input id="agency-verification-document" form="agency-document-upload" type="file" name="document" accept="application/pdf" class="mt-2 block min-h-11 w-full text-sm text-[#607985] file:mr-4 file:border-0 file:bg-[#f1f6f4] file:px-4 file:py-3 file:text-sm file:font-semibold file:text-[#173042]" required>
                                </div>
                                <button type="submit" form="agency-document-upload" class="inline-flex items-center justify-center border border-[#173042] bg-[#173042] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#0f2431]">
                                    {{ __('messages.submit_verification_bundle') }}
                                </button>
                            </div>
                        @endif

                        @php
                            $showLatestDocumentStatus = $latestVerificationDocument !== null
                                && $agency->verification_status->value === 'pending';
                            $documentHistory = $agency->documents->sortByDesc('uploaded_at')
                                ->reject(fn ($document) => $showLatestDocumentStatus && $document->id === $latestVerificationDocument?->id);
                        @endphp
                        @if ($documentHistory->isNotEmpty() || ! $showLatestDocumentStatus)
                            <div class="mt-6 border-t agency-divider pt-4">
                                <h3 class="text-sm font-bold">{{ $showLatestDocumentStatus ? __('messages.previous_verification_submissions') : __('messages.document_review_status') }}</h3>
                                <div class="mt-3 space-y-2">
                                    @forelse ($documentHistory as $document)
                                        @php $documentStatus = $document->status->value ?? $document->status; @endphp
                                        <div class="agency-panel-muted flex items-center justify-between gap-3 border p-3">
                                            <span class="min-w-0"><span class="agency-text-primary block truncate text-sm font-semibold">{{ $document->type->value === 'other' ? __('messages.verification_bundle') : __('messages.'.$document->type->value) }}</span><span class="agency-text-subtle mt-1 block text-xs">{{ $document->uploaded_at?->translatedFormat('d M Y') }}</span></span>
                                            <div class="flex shrink-0 items-center gap-2">
                                                <x-agency.status-badge :label="__('messages.document_status_'.$documentStatus)" :tone="$documentStatus === 'approved' ? 'success' : ($documentStatus === 'rejected' ? 'danger' : 'warning')" />
                                                @if ($document->canBeModified() && $document->id !== $latestVerificationDocument?->id)
                                                    <button type="submit" form="agency-document-delete-{{ $document->id }}" data-document-delete-icon class="delete-icon-button delete-icon-button-small" aria-label="{{ __('messages.delete_verification_document') }}" title="{{ __('messages.delete_verification_document') }}">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M5 7l1 14h12l1-14M9 7V4h6v3"/></svg>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <p class="agency-text-subtle text-sm">{{ __('messages.no_documents') }}</p>
                                    @endforelse
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-2">
                    <button type="submit" name="settings_tab" value="info" class="inline-flex items-center justify-center border border-[#e76f51] bg-[#e76f51] px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#d95f42]">
                        {{ __('messages.save_profile') }}
                    </button>
                </div>
                </section>
            </form>
                <section id="settings-panel-media" role="tabpanel" aria-labelledby="settings-tab-media" tabindex="0" data-settings-panel="media" class="{{ $activeSettingsTab === 'media' ? '' : 'hidden' }} grid min-w-0 gap-6 xl:grid-cols-2">
                    <div class="agency-panel min-w-0 border p-6 shadow-sm">
                        <h2 class="text-lg font-bold">{{ __('messages.media') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-[#607985]">{{ __('messages.agency_media_help_text') }}</p>
                        <div class="mt-6 grid gap-6">
                            <div>
                                <label class="block text-sm font-semibold text-[#173042]">{{ __('messages.upload_logo') }}</label>
                                @if ($agency->logoUrl())
                                    <img id="agency-logo-preview" src="{{ $agency->logoUrl() }}" alt="{{ __('messages.agency_logo_alt', ['name' => $agency->company_name]) }}" class="agency-panel-muted mt-3 h-20 w-20 border object-cover" width="80" height="80">
                                    <label class="agency-text-subtle mt-2 inline-flex items-center gap-2 text-xs"><input form="agency-profile-update" type="checkbox" name="remove_logo" value="1">{{ __('messages.remove_current_logo') }}</label>
                                @else
                                    <div id="agency-logo-preview-fallback" class="agency-panel-muted mt-3 flex h-20 w-20 items-center justify-center border text-2xl font-bold">{{ str($agency->company_name)->substr(0, 1)->upper() }}</div>
                                    <img id="agency-logo-preview" alt="{{ __('messages.agency_logo_alt', ['name' => $agency->company_name]) }}" class="mt-3 hidden h-20 w-20 border object-cover" width="80" height="80">
                                @endif
                                <input form="agency-profile-update" type="file" name="logo" accept="image/jpeg,image/png,image/webp" data-image-preview-input="#agency-logo-preview" data-max-file-size-bytes="2097152" data-file-size-message="{{ __('messages.image_upload_too_large', ['size' => 2]) }}" data-file-size-error-id="agency-logo-size-error" aria-describedby="agency-logo-size-hint agency-logo-size-error" class="mt-2 block w-full text-sm text-[#607985] file:mr-4 file:border-0 file:bg-[#f1f6f4] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-[#173042]">
                                <p id="agency-logo-size-hint" class="mt-1 text-xs text-[#607985]">{{ __('messages.image_upload_size_limit', ['size' => 2]) }}</p>
                                <p id="agency-logo-size-error" class="mt-1 text-sm font-medium text-red-700" role="alert" @if (! $errors->has('logo')) hidden @endif>{{ $errors->first('logo') }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-[#173042]">{{ __('messages.upload_cover') }}</label>
                                @if ($agency->coverImageUrl())
                                    <img id="agency-cover-preview" src="{{ $agency->coverImageUrl() }}" alt="{{ __('messages.upload_cover') }}" class="agency-panel-muted mt-3 h-28 w-full border object-cover" width="640" height="112">
                                    <label class="agency-text-subtle mt-2 inline-flex items-center gap-2 text-xs"><input form="agency-profile-update" type="checkbox" name="remove_cover_image" value="1">{{ __('messages.remove_current_cover') }}</label>
                                @else
                                    <div id="agency-cover-preview-fallback" class="agency-panel-muted mt-3 flex h-28 items-center justify-center border border-dashed text-xs agency-text-subtle">{{ __('messages.no_cover_uploaded') }}</div>
                                    <img id="agency-cover-preview" alt="{{ __('messages.upload_cover') }}" class="mt-3 hidden h-28 w-full border object-cover" width="640" height="112">
                                @endif
                                <input form="agency-profile-update" type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" data-image-preview-input="#agency-cover-preview" data-max-file-size-bytes="4194304" data-file-size-message="{{ __('messages.image_upload_too_large', ['size' => 4]) }}" data-file-size-error-id="agency-cover-size-error" aria-describedby="agency-cover-size-hint agency-cover-size-error" class="mt-2 block w-full text-sm text-[#607985] file:mr-4 file:border-0 file:bg-[#f1f6f4] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-[#173042]">
                                <p id="agency-cover-size-hint" class="mt-1 text-xs text-[#607985]">{{ __('messages.image_upload_size_limit', ['size' => 4]) }}</p>
                                <p id="agency-cover-size-error" class="mt-1 text-sm font-medium text-red-700" role="alert" @if (! $errors->has('cover_image')) hidden @endif>{{ $errors->first('cover_image') }}</p>
                            </div>
                        </div>
                        <button type="submit" form="agency-profile-update" name="settings_tab" value="media" class="mt-6 inline-flex items-center justify-center border border-[#e76f51] bg-[#e76f51] px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#d95f42]">
                            {{ __('messages.save_profile') }}
                        </button>
                    </div>

                    <div class="agency-panel min-w-0 border p-6 shadow-sm">
                        <h2 class="text-lg font-bold">{{ __('messages.profile_photo') }}</h2>
                        <p class="agency-text-subtle mt-2 text-sm">{{ __('messages.agency_profile_photo_hint') }}</p>
                        <div class="mt-5 flex items-center gap-4">
                            <span class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#173042] text-xl font-bold text-white">
                                @if (auth()->user()->profile_photo_path)
                                    <img src="{{ auth()->user()->profilePhotoUrl() }}" alt="{{ auth()->user()->name }}" class="h-full w-full object-cover">
                                @else
                                    {{ str(auth()->user()->name)->substr(0, 1)->upper() }}
                                @endif
                            </span>
                        </div>
                        <form action="{{ route('settings.profile-photo', ['lang' => app()->getLocale()]) }}" method="POST" enctype="multipart/form-data" class="mt-6 grid gap-4">
                            @csrf
                            <label class="text-sm font-semibold">
                                {{ __('messages.choose_photo') }}
                                <input type="file" name="profile_photo" accept="image/*" required data-max-file-size-bytes="5242880" data-file-size-message="{{ __('messages.image_upload_too_large', ['size' => 5]) }}" data-file-size-error-id="agency-owner-photo-size-error" aria-describedby="agency-owner-photo-size-hint agency-owner-photo-size-error" class="agency-input mt-2 block w-full border p-2 text-sm">
                                <span id="agency-owner-photo-size-hint" class="agency-text-subtle mt-1 block text-xs">{{ __('messages.image_upload_size_limit', ['size' => 5]) }}</span>
                                <span id="agency-owner-photo-size-error" class="mt-1 block text-sm font-medium text-red-700" role="alert" @if (! $errors->has('profile_photo')) hidden @endif>{{ $errors->first('profile_photo') }}</span>
                            </label>
                            <button type="submit" class="agency-button-primary w-fit border px-5 py-3 text-sm font-bold">{{ __('messages.upload_photo') }}</button>
                        </form>
                    </div>
                </section>

                <section id="settings-panel-security" role="tabpanel" aria-labelledby="settings-tab-security" tabindex="0" data-settings-panel="security" class="{{ $activeSettingsTab === 'security' ? '' : 'hidden' }} agency-panel w-full max-w-2xl border p-6 shadow-sm">
                    <h2 class="text-lg font-bold">{{ __('messages.update_password') }}</h2>
                        @if (session('password_status'))
                            <p class="mt-3 text-sm font-semibold text-[#2f9e7a]">{{ session('password_status') }}</p>
                        @endif
                        @if ($errors->has('password'))
                            <p class="mt-3 text-sm font-semibold text-[#b42318]">{{ $errors->first('password') }}</p>
                        @endif
                    <form method="POST" action="{{ route('settings.password', ['lang' => app()->getLocale()]) }}" class="mt-5 grid gap-5">
                            @csrf
                            @method('PUT')
                        <label class="grid gap-2 text-sm font-semibold text-[#173042]" for="password">{{ __('messages.new_password') }}<input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required class="w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm font-normal outline-none focus:border-[#e76f51]"></label>
                        <label class="grid gap-2 text-sm font-semibold text-[#173042]" for="password_confirmation">{{ __('messages.confirm_password') }}<input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required class="w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm font-normal outline-none focus:border-[#e76f51]"></label>
                        <button type="submit" class="inline-flex w-fit items-center justify-center border border-[#173042] bg-[#173042] px-5 py-3 text-sm font-bold text-white hover:bg-[#0f2431]">{{ __('messages.save_new_password') }}</button>
                    </form>
                </section>

                <section id="settings-panel-help" role="tabpanel" aria-labelledby="settings-tab-help" tabindex="0" data-settings-panel="help" class="{{ $activeSettingsTab === 'help' ? '' : 'hidden' }} agency-panel border p-5 shadow-sm sm:p-8">
                    <h2 class="text-lg font-bold">{{ __('messages.help_information') }}</h2>
                    <p class="agency-text-subtle mt-2 text-sm">{{ __('messages.settings_help_text') }}</p>
                    <nav aria-label="{{ __('messages.help_information') }}" class="mt-5 grid gap-3 border-t agency-divider pt-5 sm:grid-cols-2">
                        @foreach ([
                            'faq' => __('messages.help_faq'),
                            'how-it-works' => __('messages.how_it_works'),
                            'contact' => __('messages.contact_us'),
                            'privacy' => __('messages.privacy_policy'),
                            'terms' => __('messages.terms_of_use'),
                            'accessibility' => __('messages.accessibility'),
                            'for-agencies' => __('messages.for_agencies'),
                        ] as $route => $label)
                            <a data-settings-help-link href="{{ route($route) }}" class="agency-panel-muted flex items-center justify-between gap-4 border px-4 py-4 text-sm font-semibold agency-text-subtle transition hover:border-[#e76f51] hover:text-[#173042]">
                                <span>{{ $label }}</span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                        @endforeach
                    </nav>
                </section>
            </div>
            <form id="agency-document-upload" method="POST" action="{{ route('agency.documents.store', ['lang' => app()->getLocale()]) }}" enctype="multipart/form-data" class="hidden">@csrf</form>
            @if ($latestVerificationDocument ?? false)
                <form id="agency-document-update" method="POST" action="{{ route('agency.documents.update', ['document' => $latestVerificationDocument->id, 'lang' => app()->getLocale()]) }}" enctype="multipart/form-data" class="hidden">@csrf @method('PUT')</form>
            @endif
            @foreach ($agency->documents as $document)
                @if ($document->canBeModified())
                    <form id="agency-document-delete-{{ $document->id }}" method="POST" action="{{ route('agency.documents.destroy', ['document' => $document->id, 'lang' => app()->getLocale()]) }}" onsubmit='return confirm(@json(__('messages.delete_document_confirm')))' class="hidden">@csrf @method('DELETE')</form>
                @endif
            @endforeach
        </div>
    </div>
    <script>
        (() => {
            const filterInput = document.querySelector('[data-destination-filter]');
            const list = document.querySelector('[data-destination-list]');
            if (!filterInput || !list) return;
            const selectedCount = document.querySelector('[data-destination-selected-count]');
            const selectedCountLabel = @json(__('messages.destinations_selected', ['count' => ':count']));

            const normalizeText = (value = '') => value
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();

            const applyDestinationFilter = () => {
                const query = normalizeText(filterInput.value);
                list.querySelectorAll('.destination-option').forEach((option) => {
                    const name = normalizeText(option.dataset.destinationName || option.textContent);
                    const match = !query || name.includes(query);
                    option.style.display = match ? '' : 'none';
                });
            };

            filterInput.addEventListener('input', applyDestinationFilter);
            filterInput.addEventListener('keyup', applyDestinationFilter);
            filterInput.addEventListener('search', applyDestinationFilter);
            list.addEventListener('change', () => {
                const count = list.querySelectorAll('input[type="checkbox"]:checked').length;
                if (selectedCount) {
                    selectedCount.textContent = selectedCountLabel.replace(':count', String(count));
                }
            });
            filterInput.addEventListener('focus', () => {
                const listItems = [...list.querySelectorAll('.destination-option')].sort((a, b) => {
                    const left = (a.dataset.destinationName || a.textContent).toLowerCase();
                    const right = (b.dataset.destinationName || b.textContent).toLowerCase();
                    return left.localeCompare(right);
                });
                listItems.forEach((option) => list.appendChild(option));
                applyDestinationFilter();
            });
        })();
    </script>
</x-agency-shell>
