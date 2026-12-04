<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Mail\UserLoginConfirmationMail;
use App\Mail\UserSecurityAlertMail;
use App\Mail\VerifyAccountMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class UserSecurityNotificationService
{
    /**
     * @param  array<string, string|null>  $context
     */
    public function send(User $user, string $event, array $context = []): bool
    {
        return $this->sendToAddress(
            $user->email,
            $user->name,
            $event,
            $context,
            $user->id,
            $user->preferredLocale(),
        );
    }

    /**
     * @param  array<string, string|null>  $context
     */
    public function sendToAddress(
        string $address,
        string $name,
        string $event,
        array $context = [],
        ?int $userId = null,
        ?string $locale = null,
    ): bool {
        $ipAddress = $context['ip_address'] ?? null;
        $device = $context['device'] ?? null;
        unset($context['ip_address'], $context['device']);
        $locale ??= app()->getLocale();

        try {
            Mail::to($address)->locale($locale)->send(new UserSecurityAlertMail(
                name: $name,
                eventMessage: Lang::get('messages.security_events.'.$event, $context, $locale),
                time: now()->timezone(config('app.timezone'))->format('Y-m-d H:i T'),
                ipAddress: $ipAddress,
                device: $device,
            ));
        } catch (TransportExceptionInterface $exception) {
            Log::warning('User security notification could not be delivered.', [
                'user_id' => $userId,
                'event' => $event,
                'recipient_hash' => hash('sha256', mb_strtolower($address)),
                'exception' => $exception,
            ]);

            return false;
        }

        return true;
    }

    public function sendVerificationLink(User $user): bool
    {
        $locale = $user->preferredLocale();
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(2),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
                'lang' => $locale,
            ],
        );

        try {
            Mail::to($user->email)->locale($locale)->send(new VerifyAccountMail($user->name, $verificationUrl));
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Account verification email could not be delivered.', [
                'user_id' => $user->id,
                'exception' => $exception,
            ]);

            return false;
        }

        return true;
    }

    public function sendLoginConfirmation(User $user, string $token, Request $request): bool
    {
        $locale = $user->preferredLocale();

        try {
            Mail::to($user->email)->locale($locale)->send(new UserLoginConfirmationMail(
                name: $user->name,
                confirmationUrl: route('user-login.confirm', ['token' => $token, 'lang' => $locale]),
                time: now()->timezone(config('app.timezone'))->format('Y-m-d H:i T'),
                ipAddress: $request->ip(),
                device: $this->deviceName($request),
            ));
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Unrecognized sign-in confirmation email could not be delivered.', [
                'user_id' => $user->id,
                'exception' => $exception,
            ]);

            return false;
        }

        return true;
    }

    /**
     * @param  array<string, string>  $context
     */
    public function notifyOtherAdmins(User $actor, string $event, array $context = []): void
    {
        User::query()
            ->where('role', UserRole::ADMIN)
            ->whereKeyNot($actor->id)
            ->each(fn (User $admin) => $this->send($admin, $event, $context));
    }

    public function deviceName(Request $request): string
    {
        return mb_substr((string) $request->userAgent(), 0, 160);
    }
}
