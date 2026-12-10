<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Agency;
use App\Models\User;
use App\Notifications\AgencyActivityNotification;
use App\Services\CountryCatalogueSynchronizer;
use App\Support\PhoneCountries;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class PasswordSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $countryCatalogue = Mockery::mock(CountryCatalogueSynchronizer::class);
        $countryCatalogue->shouldReceive('synchronize')->zeroOrMoreTimes()->andReturn(false);
        $this->app->instance(CountryCatalogueSynchronizer::class, $countryCatalogue);
    }

    public function test_traveler_settings_provide_selectable_sections_and_account_header_popovers(): void
    {
        $traveler = User::factory()->create([
            'role' => UserRole::TRAVELER,
            'phone' => null,
        ]);

        $response = $this->actingAs($traveler)->get(route('settings'));

        $response->assertSee('data-settings-tablist role="tablist"', false)
            ->assertSee('id="settings-tab-profile" role="tab" aria-controls="settings-panel-profile" aria-selected="true"', false)
            ->assertSee('data-settings-tab="photo"', false)
            ->assertSee('data-settings-tab="security"', false)
            ->assertSee('data-settings-tab="help"', false)
            ->assertSee('data-settings-panel="help"', false)
            ->assertSee(route('faq'), false)
            ->assertSee(route('how-it-works'), false)
            ->assertSee(route('contact'), false)
            ->assertSee(route('privacy'), false)
            ->assertSee(route('terms'), false)
            ->assertSee(route('accessibility'), false)
            ->assertSee(route('for-agencies'), false)
            ->assertSee('data-account-popover-toggle="account-notifications"', false)
            ->assertSee('data-account-popover-toggle="account-profile-menu"', false)
            ->assertSee('data-phone-country', false)
            ->assertSee('class="account-language-switch', false)
            ->assertSee('aria-pressed="true" data-lang-button data-account-locale="en"', false)
            ->assertSee('aria-pressed="false" data-lang-button data-account-locale="fr"', false)
            ->assertSee('placeholder="e.g. ', false)
            ->assertSee('value="CA"', false)
            ->assertSee('data-dial-code="+1"', false)
            ->assertSee('value="FR"', false)
            ->assertSee('data-dial-code="+33"', false);
    }

    public function test_selected_language_is_saved_and_used_as_the_user_default(): void
    {
        $traveler = User::factory()->create(['role' => UserRole::TRAVELER]);

        $this->actingAs($traveler)
            ->get(route('settings', ['lang' => 'fr']))
            ->assertSee('lang="fr"', false);

        $this->assertDatabaseHas('users', [
            'id' => $traveler->id,
            'preferred_locale' => 'fr',
        ]);

        $this->withSession(['locale' => 'en'])
            ->get(route('settings'))
            ->assertSee('lang="fr"', false);
    }

    public function test_every_phone_country_has_a_valid_example_number(): void
    {
        foreach (PhoneCountries::all() as $countryCode => $country) {
            $exampleNumber = PhoneCountries::exampleNumber($countryCode);

            $this->assertNotSame('', $exampleNumber, "Missing a {$country['name']} example phone number.");
            $this->assertNotNull(
                PhoneCountries::format($countryCode, $exampleNumber),
                "The {$country['name']} example phone number is not valid for its region.",
            );
        }
    }

    public function test_traveler_can_save_their_profile_category_and_country_phone_number(): void
    {
        Mail::fake();
        $traveler = User::factory()->create(['role' => UserRole::TRAVELER]);

        $response = $this->from(route('settings'))->actingAs($traveler)->put(route('settings.profile'), [
            'name' => $traveler->name,
            'email' => $traveler->email,
            'phone_country' => 'CM',
            'phone_number' => '677123456',
            'profile_category' => 'student',
        ]);

        $response->assertRedirect(route('settings'))
            ->assertSessionHas('status', 'Profile updated.');
        $this->assertSame('+237677123456', $traveler->fresh()->phone);
        $this->assertSame('student', $traveler->fresh()->profile_category);
    }

    public function test_traveler_can_save_a_phone_number_with_another_selected_country_code(): void
    {
        Mail::fake();
        $traveler = User::factory()->create(['role' => UserRole::TRAVELER]);

        $response = $this->from(route('settings'))->actingAs($traveler)->put(route('settings.profile'), [
            'name' => $traveler->name,
            'email' => $traveler->email,
            'phone_country' => 'US',
            'phone_number' => '6502530000',
            'profile_category' => 'tourist',
        ]);

        $response->assertRedirect(route('settings'));
        $this->assertSame('+16502530000', $traveler->fresh()->phone);
        $this->assertSame('tourist', $traveler->fresh()->profile_category);
    }

    public function test_traveler_can_save_a_french_national_number_with_its_trunk_prefix(): void
    {
        Mail::fake();
        $traveler = User::factory()->create(['role' => UserRole::TRAVELER]);

        $response = $this->from(route('settings'))->actingAs($traveler)->put(route('settings.profile'), [
            'name' => $traveler->name,
            'email' => $traveler->email,
            'phone_country' => 'FR',
            'phone_number' => '0612345678',
            'profile_category' => 'tourist',
        ]);

        $response->assertRedirect(route('settings'));
        $this->assertSame('+33612345678', $traveler->fresh()->phone);
    }

    public function test_cameroon_phone_number_rejects_an_invalid_number(): void
    {
        $traveler = User::factory()->create([
            'role' => UserRole::TRAVELER,
            'phone' => null,
        ]);

        $response = $this->actingAs($traveler)->from(route('settings'))->put(route('settings.profile'), [
            'name' => $traveler->name,
            'email' => $traveler->email,
            'phone_country' => 'CM',
            'phone_number' => '67712345',
            'profile_category' => 'employee',
        ]);

        $response->assertRedirect(route('settings'))
            ->assertSessionHasErrors([
                'phone_number' => __('messages.phone_country_invalid', [
                    'country' => 'Cameroon',
                ]),
            ]);
        $this->assertNull($traveler->fresh()->phone);
        $this->assertNull($traveler->fresh()->profile_category);
    }

    public function test_cameroon_phone_number_rejects_an_invalid_prefix_even_when_it_has_nine_digits(): void
    {
        $traveler = User::factory()->create([
            'role' => UserRole::TRAVELER,
            'phone' => null,
        ]);

        $response = $this->actingAs($traveler)->from(route('settings'))->put(route('settings.profile'), [
            'name' => $traveler->name,
            'email' => $traveler->email,
            'phone_country' => 'CM',
            'phone_number' => '123456789',
            'profile_category' => 'employee',
        ]);

        $response->assertRedirect(route('settings'))
            ->assertSessionHasErrors([
                'phone_number' => __('messages.phone_country_invalid', [
                    'country' => 'Cameroon',
                ]),
            ]);
        $this->assertNull($traveler->fresh()->phone);
    }

    public function test_traveler_profile_category_must_be_a_supported_choice(): void
    {
        $traveler = User::factory()->create(['role' => UserRole::TRAVELER]);

        $response = $this->actingAs($traveler)->from(route('settings'))->put(route('settings.profile'), [
            'name' => $traveler->name,
            'email' => $traveler->email,
            'phone_country' => 'CM',
            'phone_number' => '',
            'profile_category' => 'something-else',
        ]);

        $response->assertRedirect(route('settings'))
            ->assertSessionHasErrors('profile_category');
        $this->assertNull($traveler->fresh()->profile_category);
    }

    public function test_traveler_header_shows_only_the_current_users_unread_notifications(): void
    {
        $traveler = User::factory()->create(['role' => UserRole::TRAVELER]);
        $otherTraveler = User::factory()->create(['role' => UserRole::TRAVELER]);
        $traveler->notify(new AgencyActivityNotification('Your trip update', 'The agency replied to your request.', 'inquiry_reply'));
        $otherTraveler->notify(new AgencyActivityNotification('Another traveler update', 'This notification is private.', 'inquiry_reply'));

        $response = $this->actingAs($traveler)->get(route('settings'));

        $response->assertSee('Your trip update')
            ->assertSee('The agency replied to your request.')
            ->assertSee('1 '.__('messages.unread_notifications'))
            ->assertDontSee('Another traveler update');
    }

    public function test_traveler_can_update_their_password_from_account_settings(): void
    {
        $traveler = User::factory()->create([
            'role' => UserRole::TRAVELER,
            'password' => 'old-password',
        ]);
        $settings = $this->actingAs($traveler)->get(route('settings'));

        $settings->assertSee('name="password"', false);
        $settings->assertSee('name="password_confirmation"', false);

        $response = $this->put(route('settings.password'), [
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('password_status', __('messages.password_updated_successfully'));
        $this->assertTrue(Hash::check('new-password123', $traveler->fresh()->password));
        $this->assertFalse(Hash::check('old-password', $traveler->fresh()->password));
    }

    public function test_agency_owner_can_update_their_password_from_agency_settings(): void
    {
        $agency = Agency::factory()->create();
        $owner = $agency->owner;
        $settings = $this->actingAs($owner)->get(route('agency.profile'));

        $settings->assertSee('name="password"', false);
        $settings->assertSee('name="password_confirmation"', false);

        $response = $this->from(route('agency.profile'))
            ->actingAs($owner)
            ->followingRedirects()
            ->put(route('settings.password'), [
                'password' => 'agency-new-password',
                'password_confirmation' => 'agency-new-password',
            ]);

        $response->assertSee(__('messages.password_updated_successfully'))
            ->assertSee('data-settings-tab="security"', false)
            ->assertDontSee('data-settings-panel="security" class="hidden', false);
        $this->assertTrue(Hash::check('agency-new-password', $owner->fresh()->password));
        $this->assertSame(UserRole::AGENCY_OWNER, $owner->fresh()->role);
    }

    public function test_agency_settings_use_tabs_and_keep_media_and_help_inside_the_page(): void
    {
        $agency = Agency::factory()->create();
        $owner = $agency->owner;

        $this->actingAs($owner)
            ->get(route('agency.dashboard'))
            ->assertSee(route('agency.profile', ['lang' => 'en']), false);

        $settings = $this->get(route('agency.profile'));

        $settings->assertSee('data-settings-tablist role="tablist"', false)
            ->assertSee('data-settings-tab="info"', false)
            ->assertSee('data-settings-tab="media"', false)
            ->assertSee('data-settings-tab="security"', false)
            ->assertSee('data-settings-tab="help"', false)
            ->assertDontSee('data-settings-tab="profile"', false)
            ->assertSee('data-settings-panel="info"', false)
            ->assertSee('data-settings-panel="media"', false)
            ->assertSee('name="logo"', false)
            ->assertSee('name="cover_image"', false)
            ->assertDontSee('name="profile_photo"', false)
            ->assertSee('data-agency-profile-services', false)
            ->assertSee(route('faq'), false)
            ->assertSee('data-agency-shell', false);
    }

    public function test_agency_help_links_keep_the_agency_shell_open(): void
    {
        $agency = Agency::factory()->create();

        $this->actingAs($agency->owner);

        foreach (['faq', 'how-it-works', 'contact', 'privacy', 'terms', 'accessibility', 'for-agencies'] as $routeName) {
            $this->get(route($routeName))
                ->assertSee('data-agency-shell', false);
        }
    }

    public function test_agency_profile_update_keeps_the_selected_settings_tab_open(): void
    {
        $agency = Agency::factory()->create();
        $owner = $agency->owner;

        $response = $this->from(route('agency.profile'))
            ->actingAs($owner)
            ->followingRedirects()
            ->put(route('agency.settings.update'), [
                'name' => $owner->name,
                'email' => $owner->email,
                'company_name' => 'Updated agency name',
                'settings_tab' => 'media',
            ]);

        $response->assertSee('id="settings-tab-media" role="tab" aria-controls="settings-panel-media" aria-selected="true"', false)
            ->assertDontSee('data-settings-panel="media" class="hidden', false);
        $this->assertSame('Updated agency name', $agency->fresh()->company_name);
    }

    public function test_agency_owner_photo_upload_returns_to_the_open_photo_section(): void
    {
        Storage::fake('public');
        $agency = Agency::factory()->create();
        $owner = $agency->owner;

        $response = $this->from(route('agency.profile'))
            ->actingAs($owner)
            ->followingRedirects()
            ->post(route('settings.profile-photo'), [
                'profile_photo' => UploadedFile::fake()->image('agency-owner.jpg'),
            ]);

        $response->assertSee(__('messages.profile_photo_updated'))
            ->assertSee('data-settings-tab="media"', false)
            ->assertDontSee('data-settings-panel="media" class="hidden', false);
        $this->assertNotNull($owner->fresh()->profile_photo_path);
        $this->assertTrue(Storage::disk('public')->exists($owner->fresh()->profile_photo_path));
    }

    public function test_password_confirmation_must_match_and_preserves_the_current_password(): void
    {
        $traveler = User::factory()->create([
            'role' => UserRole::TRAVELER,
            'password' => 'old-password',
        ]);
        $storedPassword = $traveler->password;

        $response = $this->actingAs($traveler)->from(route('settings'))->followingRedirects()->put(route('settings.password'), [
            'password' => 'new-password123',
            'password_confirmation' => 'different-password',
        ]);

        $response->assertSee('id="settings-tab-security" role="tab" aria-controls="settings-panel-security" aria-selected="true"', false)
            ->assertSee(__('validation.confirmed', ['attribute' => 'password']));
        $this->assertSame($storedPassword, $traveler->fresh()->password);
    }

    public function test_password_update_requires_authentication(): void
    {
        $response = $this->put(route('settings.password'), [
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ]);

        $response->assertRedirect(route('login'));
    }
}
