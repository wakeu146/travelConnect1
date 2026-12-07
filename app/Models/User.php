<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Hidden(['password', 'remember_token', 'profile_category', 'preferred_locale', 'location', 'latitude', 'longitude', 'location_prompt_pending', 'location_prompt_dismissed'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = ['name', 'email', 'password', 'phone', 'profile_category', 'profile_photo_path', 'google_id', 'location'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_verification_required' => 'boolean',
            'device_alerts_enabled_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'admin_session_version' => 'integer',
            'is_online' => 'boolean',
            'last_active_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'location_prompt_pending' => 'boolean',
            'location_prompt_dismissed' => 'boolean',
        ];
    }

    public function adminLoginEvents(): HasMany
    {
        return $this->hasMany(AdminLoginEvent::class);
    }

    public function adminActivities(): HasMany
    {
        return $this->hasMany(AdminUserActivity::class);
    }

    public function adminLoginChallenges(): HasMany
    {
        return $this->hasMany(AdminLoginChallenge::class);
    }

    public function adminTotpCredential(): HasOne
    {
        return $this->hasOne(AdminTotpCredential::class);
    }

    public function trustedAdminDevices(): HasMany
    {
        return $this->hasMany(TrustedAdminDevice::class);
    }

    public function trustedUserDevices(): HasMany
    {
        return $this->hasMany(TrustedUserDevice::class);
    }

    public function userDevices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
    }

    public function loginChallenges(): HasMany
    {
        return $this->hasMany(UserLoginChallenge::class);
    }

    public function requiresEmailVerification(): bool
    {
        return $this->email_verification_required && ! $this->hasVerifiedEmail();
    }

    public function agency(): HasOne
    {
        return $this->hasOne(Agency::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'user_id');
    }

    public function travelerIssues(): HasMany
    {
        return $this->hasMany(TravelerIssue::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function travelerConversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'traveler_id');
    }

    public function conversationMessages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class, 'sender_id');
    }

    public function travelRequests(): HasMany
    {
        return $this->hasMany(TravelRequest::class);
    }

    public function travelRequestProposals(): HasMany
    {
        return $this->hasMany(TravelRequestProposal::class, 'owner_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function favoriteAgencies(): BelongsToMany
    {
        return $this->belongsToMany(Agency::class, 'favorites')->withTimestamps();
    }

    public function profilePhotoUrl(): ?string
    {
        if (! $this->profile_photo_path) {
            return null;
        }

        $disk = config('filesystems.default') === 's3' ? 's3' : 'public';

        return Storage::disk($disk)->url($this->profile_photo_path);
    }

    public function preferredLocale(): ?string
    {
        $locale = $this->getAttribute('preferred_locale');

        return in_array($locale, ['en', 'fr'], true) ? $locale : (string) config('app.locale');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    public function isAgencyOwner(): bool
    {
        return $this->role === UserRole::AGENCY_OWNER;
    }

    public function isTraveler(): bool
    {
        return $this->role === UserRole::TRAVELER;
    }

    public function isOnline(): bool
    {
        return $this->is_online
            && $this->last_active_at?->greaterThan(now()->subMinutes(5)) === true;
    }
}
