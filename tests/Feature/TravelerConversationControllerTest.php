<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Agency;
use App\Models\Conversation;
use App\Models\User;
use App\Notifications\AgencyActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TravelerConversationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_traveler_can_open_inbox_from_sidebar_and_search_conversations(): void
    {
        $traveler = User::factory()->create(['role' => UserRole::TRAVELER]);

        $this->actingAs($traveler)
            ->get(route('account.conversations.index'))
            ->assertOk()
            ->assertSee(__('messages.conversation_thread.search_label'))
            ->assertSee(__('messages.inquiries'))
            ->assertSee('type="search"', false)
            ->assertSee(route('account.conversations.index', ['lang' => 'en']), false)
            ->assertSee('aria-current="page"', false)
            ->assertSee(__('messages.conversation_thread.no_conversations_title'));
    }

    public function test_traveler_can_read_and_reply_to_an_open_agency_conversation(): void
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

        Notification::fake();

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
        Notification::assertSentTo($agency->owner, AgencyActivityNotification::class);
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
