<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GuideAskTest extends TestCase
{
    use RefreshDatabase;

    public function test_logged_in_roles_can_dismiss_tc_guide_greeting_for_ten_minutes(): void
    {
        $this->travelTo('2026-12-24 12:00:00');

        foreach ([
            [UserRole::TRAVELER, 'Planning a trip? I can help you use TravelConnect.'],
            [UserRole::AGENCY_OWNER, 'Need a hand with your agency workspace?'],
            [UserRole::ADMIN, 'Need a hand navigating the admin workspace?'],
        ] as [$role, $greeting]) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->withSession(['locale' => 'en'])
                ->get(route('contact'))
                ->assertOk()
                ->assertSee($greeting)
                ->assertSee('data-tc-guide-greeting-visible="true"', false);

            $this->postJson(route('guide.greeting.dismiss'))
                ->assertOk()
                ->assertJsonPath('delay_ms', 600000);

            $this->get(route('faq'))
                ->assertOk()
                ->assertSee('data-tc-guide-greeting-visible="false"', false)
                ->assertSee('data-tc-guide-greeting-delay-ms="600000"', false);

            $this->travel(9)->minutes();

            $this->get(route('contact'))
                ->assertOk()
                ->assertSee('data-tc-guide-greeting-visible="false"', false)
                ->assertSee('data-tc-guide-greeting-delay-ms="60000"', false);

            $this->travel(1)->minutes();

            $this->get(route('faq'))
                ->assertOk()
                ->assertSee($greeting)
                ->assertSee('data-tc-guide-greeting-visible="true"', false);

            $this->postJson(route('guide.greeting.dismiss'))
                ->assertOk()
                ->assertJsonPath('delay_ms', 600000);

            $this->post(route('logout'))
                ->assertRedirect(route('home'));

            $this->actingAs($user)
                ->get(route('contact'))
                ->assertOk()
                ->assertSee('data-tc-guide-greeting-visible="true"', false);
        }
    }

    public function test_visitor_role_is_not_overridden_by_request_payload(): void
    {
        config([
            'services.tc_guide.url' => 'https://n8n.example.test/webhook/tc-guide/ask',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://n8n.example.test/webhook/tc-guide/ask' => Http::response([
                'answer' => 'Visitor answer',
                'language' => 'en',
                'role' => 'visitor',
                'grounded' => true,
                'sources' => [],
                'disclosure' => 'AI assistant',
            ]),
        ]);

        $this->postJson(route('guide.ask'), [
            'message' => 'How do I contact an agency?',
            'role' => 'admin',
            'lang' => 'en',
        ])
            ->assertOk()
            ->assertJsonPath('answer', 'Visitor answer')
            ->assertJsonPath('role', 'visitor');

        Http::assertSent(fn ($request) => $request->url() === 'https://n8n.example.test/webhook/tc-guide/ask'
            && ! $request->hasHeader('X-TC-Key')
            && $request['role'] === 'visitor'
            && $request['lang'] === 'en');
    }

    public function test_basic_auth_credentials_are_sent_only_from_server_configuration(): void
    {
        config([
            'services.tc_guide.url' => 'https://n8n.example.test/webhook/tc-guide/ask',
            'services.tc_guide.basic_auth_username' => 'guide-user',
            'services.tc_guide.basic_auth_password' => 'guide-password',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://n8n.example.test/webhook/tc-guide/ask' => Http::response([
                'answer' => 'Protected guide reply',
                'language' => 'en',
                'role' => 'visitor',
                'grounded' => true,
                'sources' => [],
                'disclosure' => 'AI assistant',
            ]),
        ]);

        $this->postJson(route('guide.ask'), ['message' => 'Hello'])
            ->assertOk()
            ->assertJsonPath('answer', 'Protected guide reply');

        Http::assertSent(fn ($request) => $request->hasHeader(
            'Authorization',
            'Basic '.base64_encode('guide-user:guide-password'),
        ));
    }

    public function test_tc_guide_key_is_sent_as_a_server_side_header_when_configured(): void
    {
        config([
            'services.tc_guide.url' => 'https://n8n.example.test/webhook/tc-guide/ask',
            'services.tc_guide.key' => 'server-side-test-key',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://n8n.example.test/webhook/tc-guide/ask' => Http::response([
                'answer' => 'Guide reply',
                'language' => 'en',
                'role' => 'visitor',
                'grounded' => true,
                'sources' => [],
                'disclosure' => 'AI assistant',
            ]),
        ]);

        $this->postJson(route('guide.ask'), ['message' => 'Hello'])
            ->assertOk()
            ->assertJsonPath('answer', 'Guide reply');

        Http::assertSent(fn ($request) => $request->hasHeader('X-TC-Key', 'server-side-test-key'));
    }

    public function test_language_is_detected_from_message_and_uses_browser_hint_for_ambiguous_text(): void
    {
        config([
            'services.tc_guide.url' => 'https://n8n.example.test/webhook/tc-guide/ask',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://n8n.example.test/webhook/tc-guide/ask' => Http::response([
                'answer' => 'Guide reply',
                'language' => 'en',
                'role' => 'visitor',
                'grounded' => true,
                'sources' => [],
                'disclosure' => 'AI assistant',
            ]),
        ]);

        $this->postJson(route('guide.ask'), [
            'message' => 'Comment réserver un voyage ?',
            'lang' => 'en',
        ])->assertOk();

        $this->postJson(route('guide.ask'), [
            'message' => 'How can I book a trip?',
            'lang' => 'fr',
        ])->assertOk();

        $this->postJson(route('guide.ask'), [
            'message' => 'Hi',
            'lang' => 'fr',
        ])->assertOk();

        Http::assertSent(fn ($request) => $request['message'] === 'Comment réserver un voyage ?'
            && $request['lang'] === 'fr');
        Http::assertSent(fn ($request) => $request['message'] === 'How can I book a trip?'
            && $request['lang'] === 'en');
        Http::assertSent(fn ($request) => $request['message'] === 'Hi'
            && $request['lang'] === 'fr');
    }

    public function test_authenticated_traveler_role_is_injected_server_side(): void
    {
        config([
            'services.tc_guide.url' => 'https://n8n.example.test/webhook/tc-guide/ask',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://n8n.example.test/webhook/tc-guide/ask' => Http::response([
                'answer' => 'Réponse voyageur',
                'language' => 'fr',
                'role' => 'traveler',
                'grounded' => true,
                'sources' => [],
                'disclosure' => 'AI assistant',
            ]),
        ]);
        $traveler = User::factory()->create(['role' => UserRole::TRAVELER]);

        $this->actingAs($traveler)
            ->postJson(route('guide.ask'), ['message' => 'Que signifie vérifié ?', 'lang' => 'fr'])
            ->assertOk()
            ->assertJsonPath('role', 'traveler');

        Http::assertSent(fn ($request) => $request['role'] === 'traveler'
            && $request['lang'] === 'fr');
    }

    public function test_agency_owner_is_sent_as_agency_role(): void
    {
        config([
            'services.tc_guide.url' => 'https://n8n.example.test/webhook/tc-guide/ask',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://n8n.example.test/webhook/tc-guide/ask' => Http::response([
                'answer' => 'Agency answer',
                'language' => 'en',
                'role' => 'agency',
                'grounded' => true,
                'sources' => [],
                'disclosure' => 'AI assistant',
            ]),
        ]);
        $agencyOwner = User::factory()->create(['role' => UserRole::AGENCY_OWNER]);

        $this->actingAs($agencyOwner)
            ->postJson(route('guide.ask'), ['message' => 'How do agencies register?', 'lang' => 'en'])
            ->assertOk()
            ->assertJsonPath('role', 'agency');

        Http::assertSent(fn ($request) => $request['role'] === 'agency');
    }

    public function test_authenticated_admin_role_is_injected_server_side(): void
    {
        config([
            'services.tc_guide.url' => 'https://n8n.example.test/webhook/tc-guide/ask',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://n8n.example.test/webhook/tc-guide/ask' => Http::response([
                'answer' => 'Admin answer',
                'language' => 'en',
                'role' => 'admin',
                'grounded' => true,
                'sources' => [],
                'disclosure' => 'AI assistant',
            ]),
        ]);
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $this->actingAs($admin)
            ->postJson(route('guide.ask'), ['message' => 'How do admins manage reviews?', 'lang' => 'en'])
            ->assertOk()
            ->assertJsonPath('role', 'admin');

        Http::assertSent(fn ($request) => $request['role'] === 'admin');
    }

    public function test_missing_webhook_url_returns_safe_failure(): void
    {
        config([
            'services.tc_guide.url' => '',
        ]);

        $this->postJson(route('guide.ask'), ['message' => 'Hello', 'lang' => 'en'])
            ->assertServiceUnavailable()
            ->assertJsonPath('grounded', false)
            ->assertJsonPath('role', 'visitor');
    }

    public function test_incomplete_basic_auth_configuration_returns_safe_failure(): void
    {
        config([
            'services.tc_guide.url' => 'https://n8n.example.test/webhook/tc-guide/ask',
            'services.tc_guide.basic_auth_username' => 'guide-user',
            'services.tc_guide.basic_auth_password' => '',
        ]);
        Http::preventStrayRequests();

        $this->postJson(route('guide.ask'), ['message' => 'Hello'])
            ->assertServiceUnavailable()
            ->assertJsonPath('grounded', false);

        Http::assertNothingSent();
    }

    public function test_message_is_required_and_limited_to_2000_characters(): void
    {
        $this->postJson(route('guide.ask'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');

        $this->postJson(route('guide.ask'), [
            'message' => str_repeat('a', 2001),
            'lang' => 'en',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');
    }
}
