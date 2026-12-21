<?php

use App\Enums\PackageStatus;
use App\Http\Controllers\AgencyAvailabilityController;
use App\Http\Controllers\AgencyBookingController;
use App\Http\Controllers\AgencyController;
use App\Http\Controllers\AgencyConversationController;
use App\Http\Controllers\AgencyCustomRequestController;
use App\Http\Controllers\AgencyDiscoveryController;
use App\Http\Controllers\AgencyNotificationController;
use App\Http\Controllers\AgencyOperationsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ReviewReportController;
use App\Http\Controllers\TravelerConversationController;
use App\Http\Controllers\TravelerCustomRequestController;
use App\Http\Controllers\TravelerIssueController;
use App\Http\Controllers\TravelerNotificationController;
use App\Http\Controllers\TravelerPackageController;
use App\Http\Controllers\UserLoginConfirmationController;
use App\Http\Middleware\PreventAuthenticatedWorkspaceCaching;
use App\Models\Agency;
use App\Models\Package;
use App\Models\User;
use App\Support\CanonicalUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/sitemap.xml', function () {
    $baseUrl = rtrim((string) config('app.url'), '/');

    $urls = [
        ['loc' => $baseUrl.'/', 'changefreq' => 'daily', 'priority' => '1.0'],
        ['loc' => $baseUrl.'/how-it-works', 'changefreq' => 'monthly', 'priority' => '0.7'],
        ['loc' => $baseUrl.'/faq', 'changefreq' => 'monthly', 'priority' => '0.5'],
        ['loc' => $baseUrl.'/contact', 'changefreq' => 'yearly', 'priority' => '0.4'],
        ['loc' => $baseUrl.'/for-agencies', 'changefreq' => 'monthly', 'priority' => '0.7'],
        ['loc' => $baseUrl.'/terms', 'changefreq' => 'yearly', 'priority' => '0.3'],
        ['loc' => $baseUrl.'/privacy', 'changefreq' => 'yearly', 'priority' => '0.3'],
        ['loc' => $baseUrl.'/accessibility', 'changefreq' => 'yearly', 'priority' => '0.3'],
    ];

    Agency::verified()
        ->get(['company_name'])
        ->each(function (Agency $agency) use (&$urls, $baseUrl): void {
            $urls[] = [
                'loc' => $baseUrl.'/agencies/'.urlencode(Str::slug($agency->company_name)),
                'changefreq' => 'weekly',
                'priority' => '0.7',
            ];
        });

    Package::query()
        ->with('agency')
        ->where('status', PackageStatus::PUBLISHED->value)
        ->whereHas('availabilities', fn ($query) => $query
            ->where('status', 'active')
            ->whereDate('departure_date', '>', today()->toDateString()))
        ->latest('updated_at')
        ->get()
        ->each(function (Package $package) use (&$urls, $baseUrl): void {
            $urls[] = [
                'loc' => $baseUrl.'/packages/'.urlencode((string) $package->getRouteKey()),
                'changefreq' => 'weekly',
                'priority' => '0.6',
            ];
        });

    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

    foreach ($urls as $url) {
        $xml .= '  <url>'."\n";
        $xml .= '    <loc>'.htmlspecialchars($url['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc>'."\n";
        $xml .= '    <changefreq>'.$url['changefreq'].'</changefreq>'."\n";
        $xml .= '    <priority>'.$url['priority'].'</priority>'."\n";
        $xml .= '  </url>'."\n";
    }

    $xml .= '</urlset>'."\n";

    return response($xml, 200, [
        'Content-Type' => 'application/xml; charset=UTF-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
})->name('sitemap');

Route::get('/robots.txt', fn () => response(file_get_contents(public_path('robots.txt')), 200, [
    'Content-Type' => 'text/plain; charset=UTF-8',
]))->name('robots');

Route::get('/', function () {
    if (Auth::check()) {
        $user = Auth::user();

        if ($user->isAgencyOwner()) {
            return redirect()->route('agency.dashboard', ['lang' => app()->getLocale()]);
        }

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('dashboard', ['lang' => app()->getLocale()]);
    }

    $destinationCounts = Package::query()
        ->select('destination')
        ->selectRaw('COUNT(*) as packages_count')
        ->where('status', PackageStatus::PUBLISHED->value)
        ->whereNotNull('destination')
        ->where('destination', '!=', '')
        ->whereHas('agency', fn (Builder $query): Builder => $query->verified())
        ->groupBy('destination')
        ->orderByDesc('packages_count')
        ->orderBy('destination')
        ->limit(6)
        ->get();

    $recentPackageIds = DB::query()
        ->fromSub(
            Package::query()
                ->select('id', 'destination')
                ->selectRaw('ROW_NUMBER() OVER (PARTITION BY destination ORDER BY published_at DESC, id DESC) as destination_rank')
                ->whereIn('destination', $destinationCounts->pluck('destination'))
                ->where('status', PackageStatus::PUBLISHED->value)
                ->whereHas('agency', fn (Builder $query): Builder => $query->verified()),
            'ranked_packages'
        )
        ->where('destination_rank', '<=', 5)
        ->pluck('id');

    $destinationPackages = Package::query()
        ->with('images')
        ->whereIn('id', $recentPackageIds)
        ->orderByDesc('published_at')
        ->orderByDesc('id')
        ->get(['id', 'destination'])
        ->groupBy('destination');

    $localDestinationImages = [
        'bali' => 'bali.jpg',
        'kyoto' => 'kyoto.jpg',
        'marrakesh' => 'marrakesh.jpg',
        'new-york' => 'new-york.jpg',
        'paris' => 'paris.jpg',
        'santorini' => 'santorini.jpg',
    ];

    $destinations = $destinationCounts->map(function (Package $destinationCount) use ($destinationPackages, $localDestinationImages): array {
        $destinationName = (string) $destinationCount->destination;
        $images = $destinationPackages->get($destinationName, collect())
            ->map(function (Package $package): ?array {
                $packageImage = $package->images->firstWhere('is_primary', true) ?? $package->images->first();
                $imageUrl = $packageImage?->publicUrl();

                if ($imageUrl === null) {
                    return null;
                }

                return [
                    'url' => $imageUrl,
                ];
            })
            ->filter()
            ->values();
        $localImage = $localDestinationImages[Str::slug($destinationName)] ?? null;

        if ($images->isEmpty() && $localImage !== null) {
            $images->push([
                'url' => asset('images/destinations/'.$localImage),
            ]);
        }

        return [
            'name' => $destinationName,
            'package_count' => (int) $destinationCount->packages_count,
            'images' => $images->all(),
        ];
    })->values();

    return view('public-home', [
        'destinations' => $destinations,
        'featuredAgencies' => Agency::verified()
            ->withCount(['reviews as published_reviews_count' => fn (Builder $query): Builder => $query
                ->where('status', 'published')
                ->where('is_hidden', false)])
            ->withAvg(['reviews as published_rating' => fn (Builder $query): Builder => $query
                ->where('status', 'published')
                ->where('is_hidden', false)], 'rating')
            ->orderByDesc('trust_score')
            ->orderBy('company_name')
            ->orderBy('id')
            ->limit(6)
            ->get(['id', 'company_name', 'description', 'address', 'logo_path', 'cover_image_path', 'updated_at']),
    ]);
})->middleware(PreventAuthenticatedWorkspaceCaching::class)->name('home');

Route::get('/destinations/{destination}', function (string $destination) {
    $packages = Package::query()
        ->where('destination', $destination)
        ->where('status', PackageStatus::PUBLISHED->value)
        ->whereHas('agency', fn (Builder $query): Builder => $query->verified());

    abort_unless($packages->exists(), 404);

    return view('destinations.show', [
        'destination' => $destination,
        'packages' => $packages
            ->with(['agency:id,company_name', 'images'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString(),
    ]);
})->name('destinations.show');

Route::get('/discover/search', [AgencyDiscoveryController::class, 'search'])
    ->middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])
    ->name('discover.search');
Route::get('/discover', [AgencyDiscoveryController::class, 'index'])
    ->middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])
    ->name('discover');
Route::get('/account/discover', [AgencyDiscoveryController::class, 'index'])
    ->middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])
    ->name('account.discover');
Route::get('/agencies/{slug}', function (string $slug) {
    /** @var User|null $user */
    $user = Auth::user();

    $fallbackAgencies = [
        'atlas-horizon-voyages' => ['name' => 'Atlas Horizon Voyages', 'country' => 'France', 'service' => 'Adventure travel', 'rating' => '4.9', 'reviews' => '38', 'description' => 'Tailor-made adventures across Europe and beyond, planned by a team that knows the routes personally.', 'cover' => asset('images/agencies/atlas-horizon.jpg')],
        'lumiere-routes' => ['name' => 'Lumiere Routes', 'country' => 'Portugal', 'service' => 'Luxury escapes', 'rating' => '4.8', 'reviews' => '31', 'description' => 'Slow travel and beautiful escapes, thoughtfully planned around the details that make a journey memorable.', 'cover' => asset('images/agencies/lumiere-routes.jpg')],
        'northstar-escapes' => ['name' => 'Northstar Escapes', 'country' => 'Canada', 'service' => 'Family holidays', 'rating' => '4.9', 'reviews' => '44', 'description' => 'Family journeys built around practical planning, local insight, and the moments that matter.', 'cover' => asset('images/agencies/northstar-escapes.jpg')],
        'sirocco-travel-house' => ['name' => 'Sirocco Travel House', 'country' => 'Morocco', 'service' => 'Cultural tours', 'rating' => '4.7', 'reviews' => '26', 'description' => 'Cultural journeys shaped by local knowledge, meaningful encounters, and carefully chosen routes.', 'cover' => asset('images/agencies/sirocco-travel.jpg')],
        'blue-fern-expeditions' => ['name' => 'Blue Fern Expeditions', 'country' => 'New Zealand', 'service' => 'Adventure travel', 'rating' => '4.8', 'reviews' => '22', 'description' => 'Outdoor journeys shaped by local expertise, flexible planning, and unforgettable landscapes.', 'cover' => asset('images/agencies/blue-fern.jpg')],
    ];

    $agencyCountries = [
        'atlas-horizon-voyages' => ['France', 'Switzerland', 'Italy'],
        'lumiere-routes' => ['Portugal', 'Spain', 'Greece'],
        'northstar-escapes' => ['Canada', 'Japan', 'Switzerland'],
        'sirocco-travel-house' => ['Morocco', 'Spain', 'Portugal'],
        'blue-fern-expeditions' => ['New Zealand', 'Australia', 'Fiji'],
    ];

    $agencyQuery = Agency::query()
        ->with([
            'countries',
            'services',
            'experiences' => function (HasMany $query) use ($user): HasMany {
                if (! $user) {
                    $query->whereNotNull('published_at');
                }

                return $query->latest('published_at');
            },
        ]);

    if ($user) {
        $agencyQuery->where('operating_status', 'active');
    } else {
        $agencyQuery->verified();
    }

    $agencyModel = $agencyQuery->get()
        ->first(fn (Agency $agency) => Str::slug($agency->company_name) === $slug);
    $suspendedAgencyExists = Agency::query()
        ->where('operating_status', 'suspended')
        ->get(['company_name'])
        ->contains(fn (Agency $agency): bool => Str::slug($agency->company_name) === $slug);

    abort_if($suspendedAgencyExists, 404);

    if (! $agencyModel && (! $user || ! isset($fallbackAgencies[$slug]))) {
        abort(404);
    }

    if ($agencyModel) {
        $agencyModel->load(['packages' => fn ($query) => $query
            ->where('status', PackageStatus::PUBLISHED->value)
            ->whereHas('availabilities', fn ($availabilityQuery) => $availabilityQuery
                ->where('status', 'active')
                ->whereDate('departure_date', '>', today()->toDateString()))
            ->with([
                'images',
                'availabilities' => fn ($availabilityQuery) => $availabilityQuery
                    ->where('status', 'active')
                    ->whereDate('departure_date', '>', today()->toDateString())
                    ->orderBy('departure_date'),
            ])]);
    }

    $agencyServices = $agencyModel
        ? $agencyModel->services->pluck('name')->sort()->values()->all()
        : [];

    $agencyData = $agencyModel
        ? [
            'name' => $agencyModel->company_name,
            'country' => $agencyModel->countries->first()?->name ?? 'Worldwide',
            'service' => $agencyServices[0] ?? 'Travel planning',
            'services' => $agencyServices,
            'rating' => (string) number_format((float) ($agencyModel->reviews()->where('status', 'published')->where('is_hidden', false)->avg('rating') ?? 0), 1),
            'reviews' => (string) ($agencyModel->reviews()->where('status', 'published')->where('is_hidden', false)->count() ?? 0),
            'description' => $agencyModel->description ?: 'Travel planning with local expertise.',
            'cover' => $agencyModel->coverImageUrl() ?? asset('images/agencies/default-agency.jpg'),
            'countries' => $agencyModel->countries->pluck('name')->all() ?: ['Worldwide'],
        ]
        : $fallbackAgencies[$slug];

    if (! array_key_exists('services', $agencyData)) {
        $agencyData['services'] = array_values(array_filter([$agencyData['service'] ?? null]));
    }

    $agencyData['countries'] = $agencyModel ? $agencyData['countries'] : ($agencyCountries[$slug] ?? [$agencyData['country']]);

    $agencyIsVerified = $agencyModel
        ? $agencyModel->verification_status?->value === 'verified'
        : ! $user;
    $profileUrl = CanonicalUrl::absolute('/agencies/'.$slug);
    $seoTitle = Str::limit(__('messages.seo.agency.title', ['name' => $agencyData['name']]), 65);
    $seoDescription = __('messages.seo.agency.description', [
        'name' => $agencyData['name'],
        'service' => $agencyData['service'],
        'destinations' => implode(', ', $agencyData['countries']),
        'description' => $agencyData['description'],
    ]);
    if ($agencyIsVerified) {
        $seoDescription = __('messages.verified_agency_badge').'. '.$seoDescription;
    }
    $seoDescription = Str::limit($seoDescription, 160);
    $schema = [[
        '@type' => 'Organization',
        '@id' => $profileUrl.'#agency',
        'name' => $agencyData['name'],
        'url' => $profileUrl,
        'description' => $agencyIsVerified
            ? __('messages.verified_agency_badge').'. '.$agencyData['description']
            : $agencyData['description'],
        'image' => $agencyData['cover'],
    ]];

    $publishedReviewCount = $agencyModel?->reviews()->where('status', 'published')->where('is_hidden', false)->count() ?? 0;
    $publishedReviews = $agencyModel?->reviews()->with('user')->where('status', 'published')->where('is_hidden', false)->orderByDesc('rating')->orderByDesc('created_at')->limit(5)->get() ?? collect();
    $visibleReviewCount = $publishedReviewCount;
    $visibleRating = $publishedReviewCount
        ? number_format((float) $agencyModel->reviews()->where('status', 'published')->where('is_hidden', false)->avg('rating'), 1)
        : '0.0';
    $ratingCounts = $agencyModel && $publishedReviewCount ? $agencyModel->reviews()->where('status', 'published')->where('is_hidden', false)->get()->groupBy('rating')->map->count() : collect();
    $pendingReview = $agencyModel && $user
        ? $agencyModel->reviews()->where('user_id', $user->id)->where('status', 'pending')->latest()->first()
        : null;
    $eligibleReviewBookings = $agencyModel && $user?->isTraveler()
        ? $user->bookings()
            ->where('agency_id', $agencyModel->id)
            ->where('status', 'completed')
            ->whereDoesntHave('review')
            ->with('package:id,title')
            ->get(['id', 'package_id', 'booking_reference', 'completed_at'])
        : collect();

    return view('agency-show', [
        'agency' => $agencyData,
        'agencyIsVerified' => $agencyIsVerified,
        'agencyModel' => $agencyModel,
        'packages' => $agencyModel?->packages ?? collect(),
        'isSaved' => $agencyModel && $user?->favoriteAgencies()->whereKey($agencyModel->id)->exists(),
        'publishedReviews' => $publishedReviews,
        'publishedReviewCount' => $publishedReviewCount,
        'visibleReviewCount' => $visibleReviewCount,
        'visibleRating' => $visibleRating,
        'ratingCounts' => $ratingCounts,
        'pendingReview' => $pendingReview,
        'eligibleReviewBookings' => $eligibleReviewBookings,
        'seoTitle' => $seoTitle,
        'seoDescription' => $seoDescription,
        'schema' => $schema,
    ]);
})->middleware(PreventAuthenticatedWorkspaceCaching::class)->name('agency.show');
Route::post('/agencies/{slug}/inquiries', [InquiryController::class, 'store'])
    ->middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])
    ->name('inquiries.store');
Route::post('/agencies/{slug}/reviews', [ReviewController::class, 'store'])
    ->middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])
    ->name('reviews.store');
Route::post('/reviews/{review}/report', [ReviewReportController::class, 'store'])
    ->middleware(['auth', PreventAuthenticatedWorkspaceCaching::class, 'throttle:10,1', 'traveler'])
    ->whereNumber('review')
    ->name('reviews.report');
Route::post('/agencies/{slug}/favorite', [FavoriteController::class, 'toggle'])
    ->middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])
    ->name('favorites.toggle');
Route::post('/agency/inquiries/{inquiry}/reply', [AgencyController::class, 'replyToInquiry'])
    ->middleware(['auth', 'agency-owner', PreventAuthenticatedWorkspaceCaching::class])
    ->name('agency.inquiries.reply');
Route::post('/agency/inquiries/{inquiry}/close', [AgencyController::class, 'closeInquiry'])
    ->middleware(['auth', 'agency-owner', PreventAuthenticatedWorkspaceCaching::class])
    ->name('agency.inquiries.close');
Route::delete('/agency/inquiries/{inquiry}', [AgencyController::class, 'destroyInquiry'])
    ->middleware(['auth', 'agency-owner', PreventAuthenticatedWorkspaceCaching::class])
    ->name('agency.inquiries.destroy');
Route::view('/how-it-works', 'how-it-works')->name('how-it-works');
Route::view('/contact', 'contact')->name('contact');
Route::view('/faq', 'faq')->name('faq');
Route::view('/for-agencies', 'for-agencies')->name('for-agencies');
Route::get('/terms', fn () => view('static-page', [
    'pageTitle' => __('messages.seo.terms.heading'),
    'seoTitle' => __('messages.seo.terms.title'),
    'seoDescription' => __('messages.seo.terms.description'),
    'pageIntro' => __('public_pages.terms.intro'),
    'pageBody' => '',
    'pageSections' => __('public_pages.terms.sections'),
    'pageLastUpdated' => __('public_pages.last_updated'),
]))->name('terms');
Route::get('/privacy', fn () => view('static-page', [
    'pageTitle' => __('messages.seo.privacy.heading'),
    'seoTitle' => __('messages.seo.privacy.title'),
    'seoDescription' => __('messages.seo.privacy.description'),
    'pageIntro' => __('public_pages.privacy.intro'),
    'pageBody' => __('messages.privacy_body'),
    'pageSections' => __('public_pages.privacy.sections'),
    'pageLastUpdated' => __('public_pages.last_updated'),
]))->name('privacy');
Route::get('/accessibility', fn () => view('static-page', [
    'pageTitle' => __('messages.seo.accessibility.heading'),
    'seoTitle' => __('messages.seo.accessibility.title'),
    'seoDescription' => __('messages.seo.accessibility.description'),
    'pageIntro' => __('public_pages.accessibility.intro'),
    'pageBody' => '',
    'pageSections' => __('public_pages.accessibility.sections'),
    'pageLastUpdated' => __('public_pages.last_updated'),
]))->name('accessibility');
Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('google.redirect');
Route::get('/auth/google/agency', [GoogleAuthController::class, 'agencyRedirect'])->name('google.agency.redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
Route::get('/login', function (Request $request) {
    $response = response()->view('auth.login');
    $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0');
    $response->headers->set('Pragma', 'no-cache');
    $response->headers->set('Expires', '0');

    return $response;
})->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware('throttle:6,1')
    ->name('verification.verify');
Route::post('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware('throttle:6,1')
    ->name('verification.confirm');
Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
    ->middleware('throttle:6,1')
    ->name('verification.send');
Route::get('/sign-in/confirm/{token}', [UserLoginConfirmationController::class, 'show'])
    ->middleware('throttle:user-login.confirm.view')
    ->name('user-login.confirm');
Route::post('/sign-in/confirm/{token}', [UserLoginConfirmationController::class, 'confirm'])
    ->middleware('throttle:user-login.confirm.approve')
    ->name('user-login.confirm.store');
Route::get('/sign-in/approval/status', [UserLoginConfirmationController::class, 'approvalStatus'])
    ->middleware('throttle:user-login.approval-status')
    ->name('user-login.approval-status');
Route::post('/sign-in/approval/complete', [UserLoginConfirmationController::class, 'completeApprovedLogin'])
    ->middleware('throttle:user-login.approval-complete')
    ->name('user-login.approval-complete');
Route::view('/register', 'auth.account-type')->name('register');
Route::get('/register/agency', [GoogleAuthController::class, 'showAgencyRegistration'])->name('register.agency');
Route::post('/register/agency', [AuthController::class, 'registerAgency'])->middleware('throttle:register')->name('register.agency.store');
Route::post('/register/agency/google', [GoogleAuthController::class, 'completeAgencyRegistration'])->middleware('throttle:register')->name('google.agency.complete');
Route::view('/register/traveler', 'auth.traveler-register')->name('register.traveler');
Route::post('/register/traveler', [AuthController::class, 'registerTraveler'])->middleware('throttle:register')->name('register.traveler.store');
Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:password.email')->name('password.email');
Route::get('/verify-reset-code', [AuthController::class, 'showCodeForm'])->name('password.code');
Route::post('/verify-reset-code', [AuthController::class, 'verifyResetCode'])->middleware('throttle:password.code')->name('password.code.verify');
Route::get('/reset-password', [AuthController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:password.reset')->name('password.update');
Route::view('/login-successful', 'auth.success')
    ->middleware(['auth', PreventAuthenticatedWorkspaceCaching::class])
    ->name('auth.success');
Route::middleware(['auth', 'agency-owner', PreventAuthenticatedWorkspaceCaching::class])->prefix('agency')->name('agency.')->group(function () {
    Route::get('/dashboard', [AgencyController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard/capacity', [AgencyController::class, 'dashboardCapacity'])->name('dashboard.capacity');
    Route::get('/profile', [AgencyController::class, 'profile'])->name('profile');
    Route::put('/profile', [AgencyController::class, 'updateProfile'])->name('settings.update');
    Route::post('/documents', [AgencyController::class, 'storeDocument'])->name('documents.store');
    Route::put('/documents/{document}', [AgencyController::class, 'updateDocument'])->name('documents.update');
    Route::delete('/documents/{document}', [AgencyController::class, 'destroyDocument'])->name('documents.destroy');
    Route::post('/experiences', [AgencyController::class, 'storeExperience'])->name('experiences.store');
    Route::delete('/experiences/{experience}', [AgencyController::class, 'destroyExperience'])->name('experiences.destroy');
    Route::get('/packages', [AgencyController::class, 'indexPackages'])->name('packages.index');
    Route::get('/packages/create', [AgencyController::class, 'createPackage'])->name('packages.create');
    Route::post('/packages', [AgencyController::class, 'storePackage'])->name('packages.store');
    Route::post('/packages/{package}/duplicate', [AgencyController::class, 'duplicatePackage'])->name('packages.duplicate');
    Route::get('/packages/{package}/edit', [AgencyController::class, 'editPackage'])->name('packages.edit');
    Route::put('/packages/{package}', [AgencyController::class, 'updatePackage'])->name('packages.update');
    Route::delete('/packages/{package}', [AgencyController::class, 'destroyPackage'])->name('packages.destroy');
    Route::post('/packages/{package}/images', [AgencyController::class, 'uploadPackageImage'])->name('packages.images.store');
    Route::delete('/packages/{package}/images/{image}', [AgencyController::class, 'deletePackageImage'])->name('packages.images.destroy');
    Route::post('/packages/{package}/images/{image}/primary', [AgencyController::class, 'setPrimaryPackageImage'])->name('packages.images.primary');

    Route::get('/availability', [AgencyAvailabilityController::class, 'index'])->name('availability.index');
    Route::get('/availability/create', [AgencyAvailabilityController::class, 'create'])->name('availability.create');
    Route::post('/availability', [AgencyAvailabilityController::class, 'store'])->name('availability.store');
    Route::get('/availability/{availability}/edit', [AgencyAvailabilityController::class, 'edit'])->name('availability.edit');
    Route::put('/availability/{availability}', [AgencyAvailabilityController::class, 'update'])->name('availability.update');
    Route::patch('/availability/{availability}/status', [AgencyAvailabilityController::class, 'updateStatus'])->name('availability.status');

    Route::get('/bookings', [AgencyBookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [AgencyBookingController::class, 'show'])->name('bookings.show');
    Route::patch('/bookings/{booking}/confirm', [AgencyBookingController::class, 'confirm'])->name('bookings.confirm');
    Route::patch('/bookings/{booking}/reject', [AgencyBookingController::class, 'reject'])->name('bookings.reject');
    Route::patch('/bookings/{booking}/cancel', [AgencyBookingController::class, 'cancel'])->name('bookings.cancel');
    Route::patch('/bookings/{booking}/complete', [AgencyBookingController::class, 'complete'])->name('bookings.complete');
    Route::get('/custom-requests', [AgencyCustomRequestController::class, 'index'])->name('custom-requests.index');
    Route::get('/custom-requests/applications', [AgencyCustomRequestController::class, 'applications'])->name('custom-requests.applications');
    Route::get('/custom-requests/{travelRequest}', [AgencyCustomRequestController::class, 'show'])->whereNumber('travelRequest')->name('custom-requests.show');
    Route::patch('/custom-requests/{travelRequest}/read', [AgencyCustomRequestController::class, 'markRead'])->whereNumber('travelRequest')->name('custom-requests.read');
    Route::get('/custom-requests/{travelRequest}/proposal', [AgencyCustomRequestController::class, 'createProposal'])->whereNumber('travelRequest')->name('custom-requests.proposal.create');
    Route::post('/custom-requests/{travelRequest}/proposal', [AgencyCustomRequestController::class, 'storeProposal'])->whereNumber('travelRequest')->name('custom-requests.proposal.store');
    Route::patch('/custom-request-proposals/{proposal}/withdraw', [AgencyCustomRequestController::class, 'withdrawProposal'])->whereNumber('proposal')->name('custom-request-proposals.withdraw');

    Route::get('/inquiries', [AgencyOperationsController::class, 'inquiries'])->name('inquiries.index');
    Route::get('/customers', [AgencyOperationsController::class, 'customers'])->name('customers.index');
    Route::get('/reviews', [AgencyOperationsController::class, 'reviews'])->name('reviews.index');
    Route::patch('/reviews/{review}/publish', [AgencyOperationsController::class, 'publishReview'])->name('reviews.publish');
    Route::post('/reviews/{review}/response', [AgencyOperationsController::class, 'respondToReview'])->name('reviews.response');
    Route::get('/payments', [AgencyOperationsController::class, 'payments'])->name('payments.index');
    Route::get('/analytics', [AgencyOperationsController::class, 'analytics'])->name('analytics.index');
    Route::get('/conversations', [AgencyConversationController::class, 'index'])->name('conversations.index');
    Route::get('/conversations/{conversation}', [AgencyConversationController::class, 'show'])->name('conversations.show');
    Route::post('/conversations/{conversation}/messages', [AgencyConversationController::class, 'send'])->name('conversations.messages.store');
    Route::get('/notifications', [AgencyNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{notification}/open', [AgencyNotificationController::class, 'open'])->name('notifications.open');
    Route::patch('/notifications/read-all', [AgencyNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [AgencyNotificationController::class, 'markRead'])->name('notifications.read');
});

Route::middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])
    ->prefix('account/conversations')
    ->name('account.conversations.')
    ->group(function (): void {
        Route::get('/', [TravelerConversationController::class, 'index'])->name('index');
        Route::get('/{conversation}', [TravelerConversationController::class, 'show'])->name('show');
        Route::post('/{conversation}/messages', [TravelerConversationController::class, 'send'])->name('messages.store');
    });

Route::get('/packages/{package}', [BookingController::class, 'packageShow'])->name('packages.show');
Route::middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])
    ->get('/packages/{package}/book', [BookingController::class, 'create'])
    ->name('bookings.create');
Route::middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])
    ->prefix('bookings')
    ->name('bookings.')
    ->group(function (): void {
        Route::get('/{booking}', [BookingController::class, 'show'])->name('show');
        Route::get('/{booking}/confirmation', [BookingController::class, 'confirmation'])->name('confirmation');
        Route::post('/{booking}/cancel', [BookingController::class, 'cancel'])->name('cancel');
    });
Route::middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])
    ->post('/packages/{package}/book', [BookingController::class, 'store'])
    ->name('bookings.store');

Route::get('/dashboard', function () {
    /** @var User $user */
    $user = Auth::user();

    if ($user->isAgencyOwner()) {
        return redirect()->route('agency.dashboard', ['lang' => app()->getLocale()]);
    }

    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    return view('auth.dashboard-overview', [
        'user' => $user,
        'savedAgencies' => $user->favoriteAgencies()
            ->with(['countries', 'services'])
            ->latest('favorites.created_at')
            ->take(3)
            ->get(),
        'savedAgencyCount' => $user->favoriteAgencies()->count(),
        'openInquiryCount' => $user->inquiries()->whereIn('status', ['open', 'responded'])->count(),
        'publishedReviewCount' => $user->reviews()->count(),
        'recentInquiries' => $user->inquiries()->with('agency')->latest()->take(3)->get(),
        'recentReviews' => $user->reviews()->with('agency')->latest()->take(3)->get(),
        'recommendedAgencies' => Agency::verified()
            ->with(['countries:id,name', 'services:id,name'])
            ->withCount(['reviews as published_reviews_count' => fn ($query) => $query->where('status', 'published')])
            ->withAvg(['reviews as published_rating' => fn ($query) => $query->where('status', 'published')], 'rating')
            ->orderByDesc('trust_score')
            ->orderBy('company_name')
            ->orderBy('id')
            ->limit(3)
            ->get(),
    ]);
})->middleware(['auth', PreventAuthenticatedWorkspaceCaching::class])->name('dashboard');
Route::get('/account/bookings', [BookingController::class, 'index'])
    ->middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])
    ->name('account.bookings');
Route::post('/account/bookings', [BookingController::class, 'storeFromAccount'])
    ->middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])
    ->name('account.bookings.store');
Route::middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])
    ->prefix('account/packages')
    ->name('account.packages.')
    ->group(function (): void {
        Route::get('/', [TravelerPackageController::class, 'index'])->name('index');
        Route::get('/{package}', [TravelerPackageController::class, 'show'])->whereNumber('package')->name('show');
    });
Route::middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])->prefix('account/custom-requests')->name('account.custom-requests.')->group(function (): void {
    Route::get('/', [TravelerCustomRequestController::class, 'index'])->name('index');
    Route::get('/create', [TravelerCustomRequestController::class, 'create'])->name('create');
    Route::post('/', [TravelerCustomRequestController::class, 'store'])->name('store');
    Route::get('/{travelRequest}', [TravelerCustomRequestController::class, 'show'])->whereNumber('travelRequest')->name('show');
    Route::post('/{travelRequest}/proposals/{proposal}/select', [TravelerCustomRequestController::class, 'select'])
        ->whereNumber(['travelRequest', 'proposal'])->name('proposals.select');
});
Route::middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])->prefix('account/issues')->name('account.issues.')->group(function (): void {
    Route::get('/', [TravelerIssueController::class, 'index'])->name('index');
    Route::get('/create', [TravelerIssueController::class, 'create'])->name('create');
    Route::post('/', [TravelerIssueController::class, 'store'])->middleware('throttle:5,1')->name('store');
    Route::get('/{issue}', [TravelerIssueController::class, 'show'])->whereNumber('issue')->name('show');
});
Route::view('/settings', 'auth.settings')
    ->middleware(['auth', PreventAuthenticatedWorkspaceCaching::class])
    ->name('settings');
Route::put('/settings/profile', [AuthController::class, 'updateProfile'])
    ->middleware(['auth', PreventAuthenticatedWorkspaceCaching::class])
    ->name('settings.profile');
Route::put('/settings/password', [AuthController::class, 'updatePassword'])
    ->middleware(['auth', PreventAuthenticatedWorkspaceCaching::class])
    ->name('settings.password');
Route::post('/settings/profile-photo', [AuthController::class, 'updateProfilePhoto'])
    ->middleware(['auth', PreventAuthenticatedWorkspaceCaching::class])
    ->name('settings.profile-photo');
Route::get('/account/saved', function () {
    /** @var User $user */
    $user = Auth::user();

    return view('auth.saved', [
        'user' => $user,
        'savedAgencies' => $user->favoriteAgencies()->with(['countries', 'services', 'owner'])->withAvg(['reviews as published_rating' => fn ($query) => $query->where('status', 'published')], 'rating')->latest('favorites.created_at')->get(),
    ]);
})->middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])->name('account.saved');
Route::get('/account/activity', function () {
    /** @var User $user */
    $user = Auth::user();

    return view('auth.activity', [
        'user' => $user,
        'notifications' => $user->notifications()->latest()->limit(20)->get(),
        'notificationCount' => $user->unreadNotifications()->count(),
        'inquiries' => $user->inquiries()->with('agency')->latest()->get(),
        'reviews' => $user->reviews()->with('agency')->latest()->get(),
    ]);
})->middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])->name('account.activity');
Route::get('/account/notifications/{notification}/open', [TravelerNotificationController::class, 'open'])
    ->middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])
    ->name('account.notifications.open');
Route::delete('/account/notifications/{notification}', function (string $notification) {
    /** @var User $user */
    $user = Auth::user();
    $user->notifications()->whereKey($notification)->firstOrFail()->delete();

    return redirect()->route('account.activity', ['lang' => app()->getLocale()]);
})->middleware(['auth', 'traveler', PreventAuthenticatedWorkspaceCaching::class])->name('account.notifications.destroy');
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware(['auth', PreventAuthenticatedWorkspaceCaching::class])
    ->name('logout');

Route::get('/reset-blade', function () {
    return view('emails/password-reset-code');
});
