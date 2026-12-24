<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\AnnouncementMail;
use App\Models\Agency;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_admin_can_save_an_announcement_as_draft(): void
    {
        Mail::fake();
        $admin = $this->actingAdmin();

        $response = $this->post(route('admin.announcements.store', ['lang' => 'en']), [
            'action' => 'draft',
            'announcements' => [[
                'title' => 'Platform maintenance',
                'message' => 'TravelConnect will be unavailable tonight.',
                'audience' => 'everyone',
            ]],
        ]);

        $response->assertRedirect(route('admin.announcements.index', ['lang' => 'en']));
        $this->assertDatabaseHas('announcements', [
            'created_by' => $admin->id,
            'title' => 'Platform maintenance',
            'audience' => 'everyone',
            'status' => 'draft',
            'recipient_count' => 0,
        ]);
        Mail::assertNothingSent();
    }

    public function test_verified_admin_can_send_an_announcement_to_travelers(): void
    {
        Mail::fake();
        $this->actingAdmin();
        User::factory()->withRole(UserRole::TRAVELER)->create(['email' => 'traveler@example.com']);
        User::factory()->withRole(UserRole::AGENCY_OWNER)->create(['email' => 'agency@example.com']);

        $response = $this->post(route('admin.announcements.store', ['lang' => 'en']), [
            'action' => 'send',
            'announcements' => [[
                'title' => 'New destinations',
                'message' => 'Explore our newly verified destinations.',
                'audience' => 'travelers',
            ]],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('announcements', [
            'title' => 'New destinations',
            'status' => 'sent',
            'audience' => 'travelers',
        ]);
        Mail::assertSent(AnnouncementMail::class, 1);
        Mail::assertSent(AnnouncementMail::class, function (AnnouncementMail $mail): bool {
            return $mail->announcementTitle === 'New destinations'
                && $mail->hasTo('traveler@example.com');
        });
    }

    public function test_verified_admin_can_send_an_announcement_to_multiple_specific_users(): void
    {
        $this->actingAdmin();
        $firstRecipient = User::factory()->withRole(UserRole::TRAVELER)->create([
            'email' => 'first-recipient@example.com',
        ]);
        $secondRecipient = User::factory()->withRole(UserRole::AGENCY_OWNER)->create([
            'email' => 'second-recipient@example.com',
        ]);
        User::factory()->withRole(UserRole::TRAVELER)->create([
            'email' => 'not-selected@example.com',
        ]);
        Mail::fake();

        $response = $this->post(route('admin.announcements.store', ['lang' => 'en']), [
            'action' => 'send',
            'announcements' => [[
                'title' => 'Selected users only',
                'message' => 'This message should reach both selected accounts.',
                'audience' => 'specific',
                'recipient_ids' => [$firstRecipient->id, $secondRecipient->id],
            ]],
        ]);

        $response->assertRedirect(route('admin.announcements.index', ['lang' => 'en']));
        $announcement = Announcement::query()->where('title', 'Selected users only')->firstOrFail();
        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'status' => 'sent',
            'recipient_count' => 2,
            'recipient_id' => $firstRecipient->id,
        ]);
        $this->assertDatabaseCount('announcement_user', 2);
        $this->assertDatabaseHas('announcement_user', [
            'announcement_id' => $announcement->id,
            'user_id' => $firstRecipient->id,
        ]);
        $this->assertDatabaseHas('announcement_user', [
            'announcement_id' => $announcement->id,
            'user_id' => $secondRecipient->id,
        ]);
        Mail::assertSent(AnnouncementMail::class, 2);
        Mail::assertSent(AnnouncementMail::class, fn (AnnouncementMail $mail): bool => $mail->hasTo('first-recipient@example.com'));
        Mail::assertSent(AnnouncementMail::class, fn (AnnouncementMail $mail): bool => $mail->hasTo('second-recipient@example.com'));
        $this->get(route('admin.announcements.index'))
            ->assertOk()
            ->assertSee($firstRecipient->name)
            ->assertSee($secondRecipient->name);
    }

    public function test_specific_recipient_requires_a_selected_user(): void
    {
        $this->actingAdmin();

        $response = $this->from(route('admin.announcements.create', ['lang' => 'en']))
            ->post(route('admin.announcements.store', ['lang' => 'en']), [
                'action' => 'send',
                'announcements' => [[
                    'title' => 'Personal notice',
                    'message' => 'Please review your account.',
                    'audience' => 'specific',
                ]],
            ]);

        $response->assertRedirect(route('admin.announcements.create', ['lang' => 'en']));
        $response->assertSessionHasErrors('announcements.0.recipient_ids');
        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_specific_draft_preserves_multiple_selected_recipients(): void
    {
        $admin = $this->actingAdmin();
        $firstRecipient = User::factory()->withRole(UserRole::TRAVELER)->create();
        $secondRecipient = User::factory()->withRole(UserRole::AGENCY_OWNER)->create();
        Mail::fake();

        $this->post(route('admin.announcements.store', ['lang' => 'en']), [
            'action' => 'draft',
            'announcements' => [[
                'title' => 'Draft for selected users',
                'message' => 'This draft keeps both recipients selected.',
                'audience' => 'specific',
                'recipient_ids' => [$firstRecipient->id, $secondRecipient->id],
            ]],
        ])->assertRedirect();

        $draft = Announcement::query()->where('created_by', $admin->id)->firstOrFail();
        $this->assertDatabaseCount('announcement_user', 2);
        $response = $this->get(route('admin.announcements.continue', ['announcement' => $draft]));
        $response
            ->assertOk()
            ->assertSee('name="announcements[0][recipient_ids][]" value="'.$firstRecipient->id.'"', false)
            ->assertSee('name="announcements[0][recipient_ids][]" value="'.$secondRecipient->id.'"', false);
        $this->assertSame(2, substr_count($response->getContent(), 'data-recipient-input checked'));
        Mail::assertNothingSent();
    }

    public function test_one_form_section_can_be_sent_without_sending_the_other_section(): void
    {
        Mail::fake();
        $this->actingAdmin();
        User::factory()->withRole(UserRole::TRAVELER)->create(['email' => 'single-section@example.com']);

        $response = $this->post(route('admin.announcements.store', ['lang' => 'en']), [
            'section_action' => '0:send',
            'announcements' => [
                [
                    'title' => 'Section one',
                    'message' => 'Only this section should be sent.',
                    'audience' => 'travelers',
                ],
                [
                    'title' => '',
                    'message' => '',
                    'audience' => 'everyone',
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('announcements', 1);
        $this->assertDatabaseHas('announcements', [
            'title' => 'Section one',
            'status' => 'sent',
        ]);
        Mail::assertSent(AnnouncementMail::class, 1);
    }

    public function test_verified_admin_can_continue_and_send_an_existing_draft(): void
    {
        Mail::fake();
        $admin = $this->actingAdmin();
        $draft = Announcement::create([
            'created_by' => $admin->id,
            'title' => 'Draft title',
            'message' => 'Draft message',
            'audience' => 'everyone',
            'status' => 'draft',
            'recipient_count' => 0,
        ]);

        $this->get(route('admin.announcements.continue', ['announcement' => $draft]))
            ->assertOk()
            ->assertSee('Draft title')
            ->assertSee('Draft message');

        $this->post(route('admin.announcements.store', ['lang' => 'en']), [
            'draft_id' => $draft->id,
            'action' => 'send',
            'announcements' => [[
                'title' => 'Updated draft title',
                'message' => 'Updated draft message',
                'audience' => 'everyone',
            ]],
        ])->assertRedirect();

        $this->assertDatabaseCount('announcements', 1);
        $this->assertDatabaseHas('announcements', [
            'id' => $draft->id,
            'title' => 'Updated draft title',
            'message' => 'Updated draft message',
            'status' => 'sent',
        ]);
    }

    public function test_verified_admin_can_copy_delete_and_view_announcements(): void
    {
        $admin = $this->actingAdmin();
        $announcement = Announcement::create([
            'created_by' => $admin->id,
            'title' => 'Copied title',
            'message' => 'Copied message',
            'audience' => 'everyone',
            'status' => 'draft',
            'recipient_count' => 0,
        ]);

        $this->get(route('admin.announcements.index'))
            ->assertOk()
            ->assertSee('Copied title');

        $this->get(route('admin.announcements.copy', ['announcement' => $announcement]))
            ->assertOk()
            ->assertSee('Copied title')
            ->assertSee('Copied message');

        $this->delete(route('admin.announcements.destroy', ['announcement' => $announcement, 'lang' => 'en']))
            ->assertRedirect();

        $this->assertSoftDeleted('announcements', ['id' => $announcement->id]);
    }

    public function test_recipient_modal_hides_internal_fields_and_displays_only_one_bulk_action_pair(): void
    {
        $this->actingAdmin();
        $agencyOwner = User::factory()->withRole(UserRole::AGENCY_OWNER)->create([
            'google_id' => 'private-google-id',
            'profile_photo_path' => 'private/profile-photo.jpg',
        ]);
        Agency::factory()->create([
            'user_id' => $agencyOwner->id,
            'logo_path' => 'private/agency-logo.jpg',
            'cover_image_path' => 'private/agency-cover.jpg',
        ]);

        $response = $this->get(route('admin.announcements.create'));

        $response->assertOk()
            ->assertSee('Agency profile')
            ->assertSee('Contact details')
            ->assertDontSee('google_id')
            ->assertDontSee('admin_session_version')
            ->assertDontSee('profile_photo_path')
            ->assertDontSee('logo_path')
            ->assertDontSee('cover_image_path')
            ->assertSee('Save this announcement')
            ->assertSee('Send this announcement');

        $content = $response->getContent();
        $this->assertSame(1, substr_count($content, 'Save all as drafts'));
        $this->assertSame(1, substr_count($content, 'Send all announcements'));
    }

    public function test_announcement_email_includes_travelconnect_details_and_site_links(): void
    {
        $mail = new AnnouncementMail('Service update', 'TravelConnect has a new update.');

        $mail->assertSeeInHtml('TravelConnect connects travelers with trusted agencies')
            ->assertSeeInHtml(route('home'))
            ->assertSeeInHtml(route('contact'))
            ->assertSeeInText('TravelConnect connects travelers with trusted agencies')
            ->assertSeeInText(route('home'))
            ->assertSeeInText(route('contact'));
    }

    private function actingAdmin(): User
    {
        $admin = User::factory()->withRole(UserRole::ADMIN)->create();
        $this->actingAs($admin)->withSession([
            'admin_login.verified_user_id' => $admin->id,
            'admin_login.session_version' => $admin->admin_session_version,
            'admin_login.verified_at' => now()->timestamp,
            'admin_login.last_activity' => now()->timestamp,
        ]);

        return $admin;
    }
}
