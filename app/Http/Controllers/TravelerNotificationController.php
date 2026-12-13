<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TravelerNotificationController extends Controller
{
    public function open(Request $request, string $notification): RedirectResponse
    {
        $travelerNotification = $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();
        $data = $travelerNotification->data;
        abort_unless(is_array($data), 404);

        $travelerNotification->markAsRead();

        if (($data['type'] ?? null) === 'booking') {
            return redirect()->route('account.bookings', [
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

        return redirect()->to(route('account.activity', [
            'lang' => app()->getLocale(),
        ]).'#account-notification-'.$travelerNotification->id);
    }
}
