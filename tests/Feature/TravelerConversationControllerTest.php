<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Agency;
use App\Models\Conversation;
use App\Models\Inquiry;
use App\Models\User;
use App\Notifications\AgencyActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TravelerConversationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_traveler_can_open_inbox_from_sidebar_and_search_conversations(): void
    {
        $traveler = User::factory()->create(['role' => UserRole::TRAVELER]);

        $response = $this->actingAs($traveler)
            ->get(route('account.conversations.index'))
            ->assertOk();

        $response
            ->assertSee(__('messages.conversation_thread.search_label'))
            ->assertSee(__('messages.inquiries'))
            ->assertSee('class="account-sidebar-logout mt-4"', false)
            ->assertSee('class="flex w-full items-center gap-3 px-3 py-2.5 text-sm font-semibold text-[#607985] hover:bg-[#fff1ed] hover:text-[#e76f51]"', false)
            ->assertSee('type="search"', false)
            ->assertSee(route('account.conversations.index', ['lang' => 'en']), false)
            ->assertSee('aria-current="page"', false)
            ->assertSee(__('messages.conversation_thread.no_conversations_title'));

        $inquiriesPosition = strpos($response->getContent(), 'href="'.route('account.conversations.index', ['lang' => 'en']).'"');
        $settingsPosition = strpos($response->getContent(), 'href="'.route('settings', ['lang' => 'en']).'"');

        self::assertIsInt($inquiriesPosition);
        self::assertIsInt($settingsPosition);
        self::assertLessThan($settingsPosition, $inquiriesPosition);
    }

    public function test_traveler_reply_on_an_open_conversation_is_delivered_to_the_agency_inbox(): void
    {
        $traveler = User::factory()->create(['role' => UserRole::TRAVELER]);
        $traveler->forceFill(['preferred_locale' => 'fr'])->save();
        $agency = Agency::factory()->create(['company_name' => 'Atlas Horizon Voyages']);
        $agency->owner->update(['name' => 'Private Agency Representative']);
        $conversation = $this->createConversation($traveler, $agency);
        $conversation->messages()->create([
            'sender_id' => $agency->owner->id,
            'body' => 'We can help with that itinerary.',
        ]);

        $this->actingAs($traveler)
            ->get(route('account.conversations.show', ['conversation' => $conversation->id]))
            ->assertOk()
            ->assertSee('Conversation avec une agence')
            ->assertSee('Répondre à Atlas Horizon Voyages')
            ->assertSee('Rédigez un message clair pour l’agence.')
            ->assertSee('Ouverte')
            ->assertSee('Atlas Horizon Voyages')
            ->assertDontSee('Private Agency Representative')
            ->assertSee('We can help with that itinerary.')
            ->assertSee('data-conversation-reply', false)
            ->assertSee(route('account.conversations.index', ['lang' => 'fr']), false);

        $this->from(route('account.conversations.show', ['conversation' => $conversation->id, 'lang' => 'en']))
            ->post(route('account.conversations.messages.store', ['conversation' => $conversation->id, 'lang' => 'en']), [
                'body' => 'Could you share the proposed travel dates?',
            ])
            ->assertRedirect(route('account.conversations.show', ['conversation' => $conversation->id, 'lang' => 'en']));

        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $traveler->id,
            'body' => 'Could you share the proposed travel dates?',
        ]);

        $notification = $agency->owner->notifications()
            ->where('type', AgencyActivityNotification::class)
            ->firstOrFail();

        $this->assertSame('conversation', $notification->data['type']);
        $this->assertSame(
            __('messages.new_conversation_message_notification', [
                'name' => $traveler->name,
                'subject' => $conversation->subject,
            ]),
            $notification->data['message'],
        );
        $this->assertSame(
            route('agency.conversations.show', ['conversation' => $conversation->id, 'lang' => 'en']),
            $notification->data['url'],
        );
        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'notifiable_type' => User::class,
            'notifiable_id' => $agency->owner->id,
            'read_at' => null,
        ]);

        $this->actingAs($agency->owner)
            ->get(route('agency.dashboard'))
            ->assertOk()
            ->assertSee('data-agency-notification-count="1"', false)
            ->assertSee($notification->data['message']);

        $this->get(route('agency.notifications.index'))
            ->assertOk()
            ->assertSee($notification->data['message'])
            ->assertSee(route('agency.notifications.open', ['notification' => $notification->id, 'lang' => 'en']), false);

        $this->get(route('agency.notifications.open', ['notification' => $notification->id]))
            ->assertRedirect('/agency/conversations/'.$conversation->id.'?lang=en');

        $this->assertDatabaseMissing('notifications', [
            'id' => $notification->id,
            'read_at' => null,
        ]);

        $this->get(route('agency.conversations.show', ['conversation' => $conversation->id]))
            ->assertOk()
            ->assertSee('Could you share the proposed travel dates?');
    }

    public function test_closed_conversation_hides_reply_form_and_rejects_new_messages(): void
    {
        $traveler = User::factory()->create(['role' => UserRole::TRAVELER]);
        $agency = Agency::factory()->create();
        $conversation = $this->createConversation($traveler, $agency, 'closed');

        $this->actingAs($traveler)
            ->get(route('account.conversations.show', ['conversation' => $conversation->id]))
            ->assertOk()
            ->assertSee(__('messages.conversation_thread.closed_notice'))
            ->assertDontSee('data-conversation-reply', false);

        $this->from(route('account.conversations.show', ['conversation' => $conversation->id, 'lang' => 'en']))
            ->post(route('account.conversations.messages.store', ['conversation' => $conversation->id, 'lang' => 'en']), [
                'body' => 'Please reopen this conversation.',
            ])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseMissing('conversation_messages', [
            'conversation_id' => $conversation->id,
            'body' => 'Please reopen this conversation.',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $agency->owner->id,
            'type' => AgencyActivityNotification::class,
        ]);
    }

    public function test_traveler_must_wait_for_agency_reply_before_sending_another_message(): void
    {
        $traveler = User::factory()->create(['role' => UserRole::TRAVELER]);
        $agency = Agency::factory()->create();
        $inquiry = Inquiry::factory()->create([
            'agency_id' => $agency->id,
            'user_id' => $traveler->id,
            'subject' => 'Planning a trip to Japan',
            'message' => 'Could you help us plan a family trip?',
            'status' => 'open',
        ]);
        $conversation = $this->createConversation($traveler, $agency);
        $conversation->update(['inquiry_id' => $inquiry->id]);
        $conversation->messages()->create([
            'sender_id' => $traveler->id,
            'body' => 'Could you help us plan a family trip?',
        ]);

        $conversationUrl = route('account.conversations.show', ['conversation' => $conversation->id]);
        $conversationUrlWithLocale = route('account.conversations.show', ['conversation' => $conversation->id, 'lang' => 'en']);

        $this->actingAs($traveler)
            ->get($conversationUrl)
            ->assertOk()
            ->assertDontSee('data-conversation-reply', false)
            ->assertSee(__('messages.conversation_thread.awaiting_agency_reply'));

        $this->from($conversationUrl)
            ->post(route('account.conversations.messages.store', ['conversation' => $conversation->id, 'lang' => 'en']), [
                'body' => 'Here are some additional details.',
            ])
            ->assertSessionHasErrors([
                'body' => __('messages.conversation_thread.wait_for_agency_reply'),
            ]);

        $this->assertDatabaseMissing('conversation_messages', [
            'conversation_id' => $conversation->id,
            'body' => 'Here are some additional details.',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $agency->owner->id,
            'type' => AgencyActivityNotification::class,
        ]);

        $this->actingAs($agency->owner)
            ->post(route('agency.inquiries.reply', ['inquiry' => $inquiry->id, 'lang' => 'en']), [
                'reply_message' => 'We can help you plan the trip.',
            ])
            ->assertRedirect();

        $this->actingAs($traveler)
            ->get($conversationUrl)
            ->assertOk()
            ->assertSee('data-conversation-reply', false);
        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $agency->owner->id,
            'body' => 'We can help you plan the trip.',
        ]);

        $this->post(route('account.conversations.messages.store', ['conversation' => $conversation->id, 'lang' => 'en']), [
            'body' => 'Thank you. We would prefer a two-week itinerary.',
        ])->assertRedirect($conversationUrlWithLocale);

        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $traveler->id,
            'body' => 'Thank you. We would prefer a two-week itinerary.',
        ]);
    }

    public function test_traveler_cannot_view_or_reply_to_another_travelers_conversation(): void
    {
        $owner = User::factory()->create(['role' => UserRole::TRAVELER]);
        $otherTraveler = User::factory()->create(['role' => UserRole::TRAVELER]);
        $agency = Agency::factory()->create();
        $conversation = $this->createConversation($owner, $agency);

        $this->actingAs($otherTraveler)
            ->get(route('account.conversations.show', ['conversation' => $conversation->id]))
            ->assertNotFound();

        $this->post(route('account.conversations.messages.store', ['conversation' => $conversation->id, 'lang' => 'en']), [
            'body' => 'This message must not be sent.',
        ])->assertNotFound();

        $this->assertDatabaseMissing('conversation_messages', [
            'conversation_id' => $conversation->id,
            'body' => 'This message must not be sent.',
        ]);
    }

    private function createConversation(User $traveler, Agency $agency, string $status = 'open'): Conversation
    {
        return Conversation::query()->create([
            'agency_id' => $agency->id,
            'traveler_id' => $traveler->id,
            'subject' => 'Planning a trip to Japan',
            'status' => $status,
        ]);
    }
}
