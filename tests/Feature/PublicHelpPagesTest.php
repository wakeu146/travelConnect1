<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicHelpPagesTest extends TestCase
{
    public function test_tc_guide_proactive_greeting_follows_the_application_locale(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get(route('contact'))
            ->assertOk()
            ->assertSee('Hi! I’m TC Guide. How can I help you today?')
            ->assertSee('data-tc-guide-greeting-wrap', false)
            ->assertSee('aria-label="Dismiss TC Guide greeting"', false);

        $this->withSession(['locale' => 'fr'])
            ->get(route('contact'))
            ->assertOk()
            ->assertSee('Bonjour ! Je suis TC Guide. Comment puis-je vous aider ?')
            ->assertSee('aria-label="Fermer le message de TC Guide"', false);
    }

    public function test_how_it_works_explains_how_travelers_can_find_and_assess_agencies(): void
    {
        $response = $this->get(route('how-it-works'));

        $response->assertOk()
            ->assertDontSee('data-account-shell', false)
            ->assertSee('Write down your destination or the kind of experience you want')
            ->assertSee('Search by an agency name, destination, country, service')
            ->assertSee('An inquiry starts a conversation; it is not itself a confirmed booking')
            ->assertSee('it is not a guarantee of service quality')
            ->assertSee(route('discover'), false)
            ->assertSee(route('for-agencies'), false);
    }

    public function test_contact_page_shows_the_published_support_email_without_unrelated_stock_imagery(): void
    {
        $response = $this->get(route('contact'));

        $response->assertOk()
            ->assertSee('mailto:travelconnect.mail@gmail.com', false)
            ->assertSee('data-journal-subscription-form', false)
            ->assertSee('Journal subscriptions are temporarily unavailable while we complete maintenance. Your email has not been subscribed.')
            ->assertDontSee('images/support/support-agent.jpg')
            ->assertDontSee('unsplash.com')
            ->assertSee(route('faq'), false)
            ->assertSee(route('how-it-works'), false)
            ->assertDontSee('phone number');
    }

    public function test_faq_page_answers_traveler_security_and_agency_questions(): void
    {
        $response = $this->get(route('faq'));

        $response->assertOk()
            ->assertSee('How do I find a travel agency?')
            ->assertSee('An inquiry opens a conversation and does not by itself reserve availability')
            ->assertSee('The confirmation link is valid for one minute')
            ->assertSee('Which verification documents are required?')
            ->assertSee('What is TC Guide?')
            ->assertSee('Still need help?')
            ->assertSee(route('contact'), false);
    }

    public function test_privacy_page_renders_structured_sections_and_privacy_request_contact(): void
    {
        $response = $this->get(route('privacy'));

        $response->assertOk()
            ->assertSee('Last updated: December 23, 2026')
            ->assertSee('Information you provide')
            ->assertSee('Cookies and similar storage')
            ->assertSee('Retention and account requests')
            ->assertSee('TC Guide AI assistant')
            ->assertSee('travelconnect.mail@gmail.com')
            ->assertSee('href="#policy-section-1"', false);
    }

    public function test_accessibility_page_describes_commitments_without_claiming_certification(): void
    {
        $response = $this->get(route('accessibility'));

        $response->assertOk()
            ->assertSee('Web Content Accessibility Guidelines (WCAG) 2.2 Level AA')
            ->assertSee('we have not certified every page or interaction as fully conformant')
            ->assertSee('Known limitations')
            ->assertSee('TC Guide chat has not been separately evaluated')
            ->assertSee('Report an accessibility issue')
            ->assertSee('travelconnect.mail@gmail.com');
    }

    public function test_terms_page_explains_platform_use_agency_verification_and_booking_expectations(): void
    {
        $response = $this->get(route('terms'));

        $response->assertOk()
            ->assertSee('Last updated: December 23, 2026')
            ->assertSee('Agency accounts and verification')
            ->assertSee('An inquiry is a request to communicate and does not by itself reserve a place')
            ->assertSee('Acceptable use')
            ->assertSee('TC Guide and AI-generated answers')
            ->assertSee('Nothing in them limits a right that cannot lawfully be limited or excluded')
            ->assertSee('href="#policy-section-1"', false);
    }

    public function test_agency_page_explains_registration_verification_and_realistic_expectations(): void
    {
        $response = $this->get(route('for-agencies'));

        $response->assertOk()
            ->assertSee('Create an agency account')
            ->assertSee('one PDF containing your travel business license')
            ->assertSee('identity proof')
            ->assertSee('Business registration')
            ->assertSee('does not guarantee bookings or business results')
            ->assertSee(route('register.agency'), false)
            ->assertSee(route('faq'), false)
            ->assertSee(route('contact'), false);
    }

    public function test_registration_forms_link_to_terms_and_privacy_pages(): void
    {
        $this->get(route('register.agency'))
            ->assertOk()
            ->assertSee(route('terms', ['lang' => 'en']), false)
            ->assertSee(route('privacy', ['lang' => 'en']), false);

        $this->get(route('register.traveler'))
            ->assertOk()
            ->assertSee(route('terms', ['lang' => 'en']), false)
            ->assertSee(route('privacy', ['lang' => 'en']), false);
    }

    public function test_account_selection_and_registration_pages_share_the_login_brand_and_home_navigation(): void
    {
        $homeUrl = route('home', ['lang' => 'en']);

        foreach ([
            route('login'),
            route('register'),
            route('register.traveler'),
            route('register.agency'),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('TravelConnect')
                ->assertSee('aria-label="Home"', false)
                ->assertSee($homeUrl, false)
                ->assertSee('lg:inline-flex', false)
                ->assertDontSee('<a href="'.$homeUrl.'" class="flex items-center gap-3 text-lg font-semibold tracking-tight"', false);
        }
    }

    public function test_public_pages_follow_the_selected_french_locale(): void
    {
        $this->followingRedirects()->get(route('contact', ['lang' => 'fr']))
            ->assertOk()
            ->assertSee('Dites-nous comment nous pouvons vous aider')
            ->assertSee('Les abonnements au journal sont temporairement indisponibles pendant la maintenance. Votre adresse e-mail n’a pas été inscrite.');

        $this->followingRedirects()->get(route('privacy', ['lang' => 'fr']))
            ->assertOk()
            ->assertSee('Dernière mise à jour : 23 décembre 2026')
            ->assertSee('Informations que vous fournissez')
            ->assertSee('Assistant IA TC Guide');

        $this->followingRedirects()->get(route('terms', ['lang' => 'fr']))
            ->assertOk()
            ->assertSee('Dernière mise à jour : 23 décembre 2026')
            ->assertSee('Demandes, réservations et voyages')
            ->assertSee('TC Guide et réponses générées par l’IA');

        $this->followingRedirects()->get(route('accessibility', ['lang' => 'fr']))
            ->assertOk()
            ->assertSee('Le chat TC Guide n’a pas fait l’objet d’une évaluation distincte');

        $this->followingRedirects()->get(route('for-agencies', ['lang' => 'fr']))
            ->assertOk()
            ->assertSee('Mettez votre expertise à la portée des voyageurs')
            ->assertSee('un seul PDF contenant la licence de votre agence de voyage');
    }

    public function test_saved_locale_takes_precedence_over_browser_language(): void
    {
        $this->withSession(['locale' => 'en'])
            ->withHeader('Accept-Language', 'fr')
            ->get(route('contact'))
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Tell us how we can help');
    }
}
