@props(['package', 'returnTo' => 'agency'])

@php($bookingDialogId = 'package-booking-'.$package->id.'-'.$returnTo)

@if (auth()->user()?->isTraveler() && $package->availabilities->isNotEmpty())
    <dialog id="{{ $bookingDialogId }}" data-package-booking-dialog data-account-dialog data-booking-modal-reopen="{{ (string) old('booking_modal_package') === (string) $package->id && old('booking_modal_return', $returnTo) === $returnTo ? 'true' : 'false' }}" class="w-full max-w-xl overflow-y-auto border border-[#dbe3e5] bg-white p-0 text-[#173042] shadow-2xl" aria-labelledby="{{ $bookingDialogId }}-title">
        <div class="p-5 sm:p-7">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.18em] text-[#e76f51]">{{ __('messages.book_this_package') }}</p>
                    <h2 id="{{ $bookingDialogId }}-title" class="mt-2 font-serif text-2xl">{{ $package->title }}</h2>
                    <p class="mt-1 text-sm text-[#607985]">{{ $package->destination }} · {{ $package->duration_days ? trans_choice('messages.duration_days_label', $package->duration_days, ['count' => $package->duration_days]) : __('messages.flexible_duration') }}</p>
                </div>
                <button type="button" data-booking-modal-close class="flex h-9 w-9 shrink-0 items-center justify-center text-[#607985] transition hover:bg-[#f1f6f4] hover:text-[#173042]" aria-label="{{ __('messages.close_booking_dialog') }}" title="{{ __('messages.close_booking_dialog') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('bookings.store', ['package' => $package->id, 'lang' => app()->getLocale()]) }}" class="mt-6 grid gap-4">
                @csrf
                <input type="hidden" name="booking_modal_package" value="{{ $package->id }}">
                <input type="hidden" name="booking_modal_return" value="{{ $returnTo }}">
                @if ($errors->any() && (string) old('booking_modal_package') === (string) $package->id)
                    <div class="border border-[#fda29b] bg-[#fef3f2] p-3 text-sm font-semibold text-[#b42318]" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif
                <div>
                    <label for="{{ $bookingDialogId }}-availability" class="block text-xs font-bold uppercase tracking-[.14em] text-[#607985]">{{ __('messages.departure') }}</label>
                    <select id="{{ $bookingDialogId }}-availability" name="package_availability_id" required class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm outline-none focus:border-[#e76f51]">
                        <option value="">{{ __('messages.select_departure') }}</option>
                        @foreach ($package->availabilities as $availability)
                            <option value="{{ $availability->id }}" @selected(old('package_availability_id') == $availability->id)>{{ $availability->departure_date->translatedFormat('d M Y') }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="{{ $bookingDialogId }}-traveler-count" class="block text-xs font-bold uppercase tracking-[.14em] text-[#607985]">{{ __('messages.traveler_count_label') }}</label>
                    <input id="{{ $bookingDialogId }}-traveler-count" type="number" min="1" name="traveler_count" value="{{ old('traveler_count', 1) }}" required class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm outline-none focus:border-[#e76f51]">
                </div>
                <div>
                    <label for="{{ $bookingDialogId }}-notes" class="block text-xs font-bold uppercase tracking-[.14em] text-[#607985]">{{ __('messages.notes') }} <span class="font-normal normal-case">({{ __('messages.optional') }})</span></label>
                    <textarea id="{{ $bookingDialogId }}-notes" name="notes" rows="3" placeholder="{{ __('messages.optional_trip_details') }}" class="mt-2 w-full border border-[#dbe3e5] bg-[#f7f8f6] px-4 py-3 text-sm outline-none focus:border-[#e76f51]">{{ old('notes') }}</textarea>
                </div>
                <p class="bg-[#f1f6f4] px-4 py-3 text-sm font-semibold text-[#173042]">{{ __('messages.from_price_per_traveler', ['price' => number_format((float) $package->price_from, 2)]) }}</p>
                <button type="submit" class="inline-flex w-full items-center justify-center bg-[#e76f51] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#d95f42]">{{ __('messages.request_booking') }}</button>
            </form>
        </div>
    </dialog>
@endif

@once
    @if (session('booking_success'))
        @php($bookingSuccess = session('booking_success'))
        <dialog data-booking-success-dialog data-account-dialog class="w-full max-w-lg overflow-y-auto border border-[#dbe3e5] bg-white p-0 text-[#173042] shadow-2xl" aria-labelledby="booking-success-title">
            <div class="p-6 text-center sm:p-8">
                <span data-booking-success-icon class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#eaf6f1] text-[#247653]" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6"><path d="m5 12 4 4L19 6"/></svg>
                </span>
                <h2 id="booking-success-title" class="mt-4 font-serif text-2xl">{{ __('messages.booking_request_received') }}</h2>
                <p class="mt-2 text-sm leading-6 text-[#607985]">{{ __('messages.booking_confirmation_reference', ['package' => $bookingSuccess['package_title'], 'reference' => $bookingSuccess['booking_reference']]) }}</p>
                <div class="mt-6 flex flex-col justify-center gap-3 sm:flex-row">
                    <a href="{{ route('account.bookings', ['lang' => app()->getLocale()]) }}" class="inline-flex items-center justify-center bg-[#e76f51] px-4 py-3 text-sm font-bold text-white transition hover:bg-[#d95f42]">{{ __('messages.my_bookings') }}</a>
                    <button type="button" data-booking-modal-close class="inline-flex items-center justify-center border border-[#dbe3e5] px-4 py-3 text-sm font-bold text-[#607985] transition hover:border-[#e76f51] hover:text-[#e76f51]">{{ __('messages.continue_browsing') }}</button>
                </div>
            </div>
        </dialog>
    @endif
@endonce

@once
    <script>
        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }

            const openButton = event.target.closest('[data-booking-modal-open]');
            if (openButton) {
                document.getElementById(openButton.getAttribute('aria-controls'))?.showModal();
            }

            const closeButton = event.target.closest('[data-booking-modal-close]');
            if (closeButton) {
                closeButton.closest('dialog')?.close();
            }

            const dialog = event.target.closest('dialog[data-package-booking-dialog], dialog[data-booking-success-dialog]');
            if (dialog && event.target === dialog) {
                dialog.close();
            }
        });

        const openBookingDialogFromSession = () => {
            document.querySelectorAll('[data-package-booking-dialog][data-booking-modal-reopen="true"]').forEach((dialog) => {
                dialog.showModal();
            });
            document.querySelector('[data-booking-success-dialog]')?.showModal();
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', openBookingDialogFromSession, { once: true });
        } else {
            openBookingDialogFromSession();
        }
    </script>
@endonce
