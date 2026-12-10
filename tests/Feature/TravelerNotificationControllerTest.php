<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\User;
use App\Notifications\AgencyActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TravelerNotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_conversation_notification_keys_are_translated_in_traveler_views(): void
    {
        $traveler = User::factory()->create(['role' => 'traveler']);
        $traveler->notify(new AgencyActivityNotification(
            'messages.new_conversation_notification_title',
            'message.new_conversation_message_notification',
            'conversation',
            route('account.conversations.index', ['lang' => 'en']),
        ));

        $popover = $this->actingAs($traveler)->get(route('account.saved'));
        $activity = $this->get(route('account.activity'));

        $popover->assertSee(__('messages.new_conversation_notification_title'))
            ->assertSee(__('messages.legacy_conversation_notification_message'))
            ->assertDontSee('messages.new_conversation_notification_title')
            ->assertDontSee('message.new_conversation_message_notification');
        $activity->assertSee(__('messages.new_conversation_notification_title'))
            ->assertSee(__('messages.legacy_conversation_notification_message'))
            ->assertDontSee('messages.new_conversation_notification_title')
            ->assertDontSee('message.new_conversation_message_notification');

        $frenchPopover = $this->followingRedirects()->get(route('account.saved', ['lang' => 'fr']));

        $frenchPopover->assertSee('Nouvelle conversation')
            ->assertSee('Un nouveau message attend dans cette conversation. Ouvrez-la pour lire les détails.');
    }

    public function test_opening_a_bell_notification_marks_only_it_read_and_removes_it_from_the_bell(): void
    {
        $traveler = User::factory()->create(['role' => 'traveler']);
        $traveler->notify(new AgencyActivityNotification(
            'Opened notification',
            'This notification was opened.',
            'review_response',
            route('account.saved', ['lang' => 'en']),
        ));
        $openedNotification = $traveler->notifications()->latest()->firstOrFail();
        $traveler->notify(new AgencyActivityNotification(
            'Still unread notification',
            'This notification is still unread.',
            'custom_request',
            route('account.saved', ['lang' => 'en']),
        ));
        $remainingNotification = $traveler->notifications()
            ->where('data->title', 'Still unread notification')
            ->firstOrFail();
        $openUrl = route('account.notifications.open', [
            'notification' => $openedNotification->id,
        ]);

        $popover = $this->actingAs($traveler)
            ->get(route('account.saved'));

        $popover->assertSee($openUrl, false)
            ->assertSee('Opened notification')
            ->assertSee('Still unread notification');

        $this->get($openUrl)->assertRedirect('/account/saved?lang=en');

        $this->assertDatabaseMissing('notifications', [
            'id' => $openedNotification->id,
            'read_at' => null,
        ]);
        $this->assertDatabaseHas('notifications', [
            'id' => $remainingNotification->id,
            'read_at' => null,
        ]);

        $this->get(route('account.saved'))
            ->assertDontSee('Opened notification')
            ->assertSee('Still unread notification');
    }

    public function test_opening_a_notification_without_a_destination_preserves_other_unread_notifications(): void
    {
        $traveler = User::factory()->create(['role' => 'traveler']);
        $traveler->notify(new AgencyActivityNotification(
            'No destination notification',
            'This notification has no destination.',
            'review_response',
        ));
        $openedNotification = $traveler->notifications()->latest()->firstOrFail();
        $traveler->notify(new AgencyActivityNotification(
            'Remaining activity notification',
            'This notification must remain unread.',
            'custom_request',
        ));
        $remainingNotification = $traveler->notifications()
            ->where('data->title', 'Remaining activity notification')
            ->firstOrFail();

        $this->actingAs($traveler)
            ->get(route('account.notifications.open', [
                'notification' => $openedNotification->id,
            ]))
            ->assertRedirectContains('/account/activity?lang=en#account-notification-'.$openedNotification->id);

        $this->get(route('account.activity'))
            ->assertSee('Remaining activity notification')
            ->assertSee(route('account.notifications.open', [
                'notification' => $remainingNotification->id,
            ]), false);

        $this->assertDatabaseMissing('notifications', [
            'id' => $openedNotification->id,
            'read_at' => null,
        ]);
        $this->assertDatabaseHas('notifications', [
            'id' => $remainingNotification->id,
            'read_at' => null,
        ]);
    }

    public function test_a_traveler_cannot_open_another_travelers_notification(): void
    {
        $traveler = User::factory()->create(['role' => 'traveler']);
        $otherTraveler = User::factory()->create(['role' => 'traveler']);
        $otherTraveler->notify(new AgencyActivityNotification(
            'Private notification',
            'This notification belongs to another traveler.',
            'custom_request',
        ));
        $notification = $otherTraveler->notifications()->firstOrFail();

        $this->actingAs($traveler)
            ->get(route('account.notifications.open', [
                'notification' => $notification->id,
            ]))
            ->assertNotFound();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'read_at' => null,
        ]);
    }

    public function test_an_agency_owner_cannot_open_a_traveler_notification(): void
    {
        $agencyOwner = Agency::factory()->create()->owner;
        $agencyOwner->notify(new AgencyActivityNotification(
            'Agency notification',
            'This notification is not available in the traveler workspace.',
            'custom_request',
        ));
        $notification = $agencyOwner->notifications()->firstOrFail();

        $this->actingAs($agencyOwner)
            ->get(route('account.notifications.open', [
                'notification' => $notification->id,
            ]))
            ->assertForbidden();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'read_at' => null,
        ]);
    }
}
