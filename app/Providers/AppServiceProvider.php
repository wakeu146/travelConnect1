<?php

namespace App\Providers;

use App\Contracts\AdminSecondFactor;
use App\Models\Agency;
use App\Models\Booking;
use App\Models\Package;
use App\Models\PackageAvailability;
use App\Notifications\AgencyActivityNotification;
use App\Policies\AgencyPolicy;
use App\Policies\BookingPolicy;
use App\Policies\PackageAvailabilityPolicy;
use App\Policies\PackagePolicy;
use App\Services\ConfiguredAdminSecondFactor;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AdminSecondFactor::class, ConfiguredAdminSecondFactor::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('components.account-shell', function (ViewInstance $view): void {
            $user = auth()->user();
            $isTraveler = $user?->isTraveler() ?? false;

            $view->with('travelerNotifications', $isTraveler
                ? $user->unreadNotifications()->latest()->limit(5)->get()
                : collect());
            $view->with('travelerUnreadNotificationCount', $isTraveler
                ? $user->unreadNotifications()->count()
                : 0);
        });

        View::composer('components.agency-shell', function (ViewInstance $view): void {
            $user = auth()->user();
            $agencyNotifications = $user?->unreadNotifications()
                ->where('type', AgencyActivityNotification::class)
                ->latest()
                ->limit(5)
                ->get() ?? collect();

            $agencyNotifications->each(static function (DatabaseNotification $notification): void {
                $notification->setAttribute('display_icon', match ($notification->data['type'] ?? null) {
                    'booking', 'custom_booking' => 'receipt',
                    'conversation', 'inquiry_closed' => 'message',
                    'custom_request' => 'clipboard',
                    'review', 'review_response', 'review_moderation' => 'star',
                    'verification_approved', 'agency_reinstated' => 'verified',
                    'verification_rejected', 'agency_suspended', 'agency_permanently_deleted' => 'alert_triangle',
                    default => 'activity',
                });
            });

            $view->with('agencyNotifications', $agencyNotifications);
            $view->with('agencyUnreadNotificationCount', $user?->unreadNotifications()
                ->where('type', AgencyActivityNotification::class)
                ->count() ?? 0);
        });

        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::policy(Agency::class, AgencyPolicy::class);
        Gate::policy(Package::class, PackagePolicy::class);
        Gate::policy(PackageAvailability::class, PackageAvailabilityPolicy::class);
        Gate::policy(Booking::class, BookingPolicy::class);

        $trustedProxies = config('admin.trusted_proxies', []);
        if ($trustedProxies !== []) {
            TrustProxies::at($trustedProxies);
        }

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by($request->string('email')->lower().'|'.$request->ip()));
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('tc-guide', fn (Request $request) => [
            Limit::perMinute(10)->by(
                'tc-guide-user:'.($request->user()?->id ?? $request->session()->getId()),
            ),
            Limit::perMinute(30)->by('tc-guide-ip:'.$request->ip()),
        ]);
        RateLimiter::for('user-login.confirm.view', fn (Request $request) => Limit::perMinute(10)->by(
            'user-login-confirm-view:'.$request->ip().'|'.hash('sha256', (string) $request->route('token')),
        ));
        RateLimiter::for('user-login.confirm.approve', fn (Request $request) => [
            Limit::perMinute(5)->by(
                'user-login-confirm-approve:'.$request->ip().'|'.hash('sha256', (string) $request->route('token')),
            ),
            Limit::perMinute(30)->by('user-login-confirm-approve-ip:'.$request->ip()),
        ]);
        RateLimiter::for('user-login.approval-status', fn (Request $request) => Limit::perMinute(30)->by(
            'user-login-approval-status:'.hash('sha256', $request->session()->getId()),
        ));
        RateLimiter::for('user-login.approval-complete', fn (Request $request) => Limit::perMinute(5)->by(
            'user-login-approval-complete:'.hash('sha256', $request->session()->getId()),
        ));
        RateLimiter::for('password.email', fn (Request $request) => [
            Limit::perMinute(5)->by('password-email:'.mb_strtolower($request->string('email')->toString())),
            Limit::perMinute(20)->by('password-ip:'.$request->ip()),
        ]);
        RateLimiter::for('password.code', fn (Request $request) => Limit::perMinute(10)->by($request->string('email')->lower().'|'.$request->ip()));
        RateLimiter::for('password.reset', fn (Request $request) => [
            Limit::perMinute(5)->by('password-reset:'.mb_strtolower((string) $request->session()->get('password_reset_verified_email')).'|'.$request->ip()),
            Limit::perMinute(20)->by('password-reset-ip:'.$request->ip()),
        ]);
        RateLimiter::for('admin.login.verify', function (Request $request) {
            $sessionKey = (string) $request->session()->get('pending_admin_login.session_key', '');
            $identifier = $sessionKey !== '' ? hash('sha256', $sessionKey) : $request->session()->getId().'|'.$request->ip();

            return [
                Limit::perMinute(5)->by('admin-code:'.$identifier),
                Limit::perMinute(20)->by('admin-code-ip:'.$request->ip()),
            ];
        });
        RateLimiter::for('admin.login.resend', function (Request $request) {
            $sessionKey = (string) $request->session()->get('pending_admin_login.session_key', '');
            $identifier = $sessionKey !== '' ? hash('sha256', $sessionKey) : $request->session()->getId().'|'.$request->ip();

            return [
                Limit::perSecond(1, (int) config('admin.login_code_resend_seconds'))->by('admin-resend:'.$identifier),
                Limit::perMinute(5)->by('admin-resend-ip:'.$request->ip()),
            ];
        });
        RateLimiter::for('admin.users.actions', fn (Request $request) => [
            Limit::perMinute(5)->by('admin-user-action:'.$request->user()?->id.'|'.$request->ip()),
            Limit::perHour(20)->by('admin-user-action-hourly:'.$request->user()?->id),
        ]);
    }
}
