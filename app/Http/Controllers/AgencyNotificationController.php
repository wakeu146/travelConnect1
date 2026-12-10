<?php

namespace App\Http\Controllers;

use App\Notifications\AgencyActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AgencyNotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $agencyNotifications = $user->notifications()
            ->where('type', AgencyActivityNotification::class);
        $unreadAgencyNotifications = $user->unreadNotifications()
            ->where('type', AgencyActivityNotification::class);

        return view('agencies.notifications.index', [
            'notifications' => $agencyNotifications->latest()->paginate(20)->withQueryString(),
            'unreadCount' => $unreadAgencyNotifications->count(),
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $agencyNotification = $request->user()
            ->notifications()
            ->where('type', AgencyActivityNotification::class)
            ->whereKey($notification)
            ->firstOrFail();
        $data = $agencyNotification->data;
        abort_unless(is_array($data), 404);

        $agencyNotification->markAsRead();

        if (($data['type'] ?? null) === 'conversation') {
            return redirect()->route('agency.inquiries.index', [
                'lang' => app()->getLocale(),
            ]);
        }

        $url = $data['url'] ?? null;
        $path = is_string($url) ? parse_url($url, PHP_URL_PATH) : null;

        if (is_string($path) && str_starts_with($path, '/') && ! str_starts_with($path, '//')) {
            $query = parse_url($url, PHP_URL_QUERY);
            $fragment = parse_url($url, PHP_URL_FRAGMENT);

            return redirect()->to(
                $path
                    .(is_string($query) && $query !== '' ? '?'.$query : '')
                    .(is_string($fragment) && $fragment !== '' ? '#'.$fragment : ''),
            );
        }

        return redirect()->to(route('agency.notifications.index', [
            'lang' => app()->getLocale(),
        ]).'#agency-notification-'.$agencyNotification->id);
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $request->user()
            ->notifications()
            ->where('type', AgencyActivityNotification::class)
            ->whereKey($notification)
            ->firstOrFail()
            ->markAsRead();

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()
            ->unreadNotifications()
            ->where('type', AgencyActivityNotification::class)
            ->update(['read_at' => now()]);

        return back();
    }
}
