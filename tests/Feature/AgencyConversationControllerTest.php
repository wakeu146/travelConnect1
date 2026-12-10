<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Agency;
use App\Models\Conversation;
use App\Models\User;
use App\Notifications\AgencyActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgencyConversationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_opens_agency_inquiries_and_conversation_route_keeps_reply_controls(): void
    {
        $traveler = User::factory()->create([
            'name' => 'Amina Traveler',
            'role' => UserRole::TRAVELER,
            'profile_photo_path' => 'profile-photos/amina-traveler.jpg',
        ]);
        $agency = Agency::factory()->create(['company_name' => 'Atlas Horizon Voyages']);
        $conversation = Conversation::query()->create([
            'agency_id' => $agency->id,
            'traveler_id' => $traveler->id,
            'subject' => 'Family trip to Japan',
            'status' => 'open',
        ]);
        $conversation->messages()->create([
            'sender_id' => $traveler->id,
            'body' => 'We are planning a family trip and would like your advice.',
        ]);
        $conversation->messages()->create([
            'sender_id' => $agency->owner->id,
            'body' => 'We can help you plan a comfortable itinerary.',
        ]);
        $agency->owner->notify(new AgencyActivityNotification(
            __('messages.new_conversation_notification_title'),
            __('messages.new_inquiry_message_notification', [
                'name' => $traveler->name,
                'subject' => $conversation->subject,
            ]),
            'conversation',
            route('agency.conversations.show', [
                'conversation' => $conversation->id,
                'lang' => 'en',
            ]),
        ));
        $notification = $agency->owner->notifications()->firstOrFail();

        $this->actingAs($agency->owner)
            ->get(route('agency.notifications.open', ['notification' => $notification->id]))
            ->assertRedirect(route('agency.inquiries.index', ['lang' => 'en']));

        $this->assertDatabaseMissing('notifications', [
            'id' => $notification->id,
            'read_at' => null,
        ]);

        $response = $this->get(route('agency.conversations.show', [
            'conversation' => $conversation->id,
        ]));

        $response->assertOk()
            ->assertSee(__('messages.conversation_thread.back_to_inbox'))
            ->assertSee(__('messages.conversation_thread.details'))
            ->assertSee(__('messages.conversation_thread.open'))
            ->assertSee(__('messages.conversation_thread.reply_to', ['name' => $traveler->name]))
            ->assertSee(__('messages.conversation_thread.reply_placeholder'))
            ->assertSee($traveler->profilePhotoUrl(), false)
            ->assertSee('Family trip to Japan')
            ->assertSee('We are planning a family trip and would like your advice.')
            ->assertSee('We can help you plan a comfortable itinerary.')
            ->assertSee('data-conversation-thread', false)
            ->assertSee('data-conversation-bubble="sent"', false)
            ->assertSee('data-conversation-bubble="received"', false)
            ->assertSee('data-conversation-reply', false)
            ->assertDontSee(__('messages.conversation_thread.related_booking'));
    }
}
