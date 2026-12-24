<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\AnnouncementMail;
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
        $response->assertSessionHasErrors('announcements.0.recipient_id');
        $this->assertDatabaseCount('announcements', 0);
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

        $this->get(route('admin.announcements.continue', ['announcement' => $draft, 'lang' => 'en']))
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

        $this->get(route('admin.announcements.index', ['lang' => 'en']))
            ->assertOk()
            ->assertSee('Copied title');

        $this->get(route('admin.announcements.copy', ['announcement' => $announcement, 'lang' => 'en']))
            ->assertOk()
            ->assertSee('Copied title')
            ->assertSee('Copied message');

        $this->delete(route('admin.announcements.destroy', ['announcement' => $announcement, 'lang' => 'en']))
            ->assertRedirect();

        $this->assertSoftDeleted('announcements', ['id' => $announcement->id]);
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
