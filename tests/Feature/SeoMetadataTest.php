<?php

namespace Tests\Feature;

use App\Enums\VerificationStatus;
use App\Models\Agency;
use App\Models\AgencyExperience;
use App\Models\Country;
use App\Models\Package;
use App\Models\PackageAvailability;
use App\Models\Review;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoMetadataTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_has_canonical_social_metadata_and_brand_schema(): void
    {
        config()->set('app.url', 'https://travelconnect.cm');

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('rel="canonical" href="https://travelconnect.cm/"', false);
        $response->assertSee('property="og:site_name" content="TravelConnect"', false);
        $response->assertSee('type="application/ld+json"', false);
        $response->assertDontSee(route('sitemap'), false);
        $response->assertDontSee(__('messages.sitemap'));
        $response->assertSee('property="og:image" content="https://travelconnect.cm/images/logos/travelconnect1.png"', false);
        $response->assertSee('property="og:image:width" content="570"', false);
        $response->assertSee('property="og:image:height" content="217"', false);
        $response->assertSee('name="robots" content="index, follow"', false);
        $response->assertSee('rel="icon" type="image/png" href="https://travelconnect.cm/images/logos/travelconnect-square.png" sizes="192x192"', false);
        $response->assertSee('images/destinations/new-york.jpg', false);
    }

    public function test_home_json_ld_contains_valid_organization_and_website_data(): void
    {
        config()->set('app.url', 'https://travelconnect.cm');

        $response = $this->get('/');

        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $matches);

        $this->assertNotEmpty($matches[1] ?? null);

        $structuredData = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $types = array_column($structuredData['@graph'], '@type');

        $this->assertSame('https://schema.org', $structuredData['@context']);
        $this->assertContains('Organization', $types);
        $this->assertContains('WebSite', $types);

        $organization = collect($structuredData['@graph'])->firstWhere('@type', 'Organization');

        $this->assertSame('https://travelconnect.cm/images/logos/travelconnect-square.png', $organization['logo']['url']);
        $this->assertSame('Cameroon', $organization['areaServed']['name']);
    }

    public function test_auth_pages_are_noindexed(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('name="robots" content="noindex, nofollow"', false);
        $response->assertSee('rel="icon" type="image/png" href="'.asset('images/logos/travelconnect-square.png').'" sizes="192x192"', false);
        $response->assertSee('rel="apple-touch-icon" href="'.asset('images/logos/travelconnect-square.png').'"', false);
        $response->assertSee('aria-label="Home"', false);
        $response->assertSee(route('home', ['lang' => 'en']), false);
        $response->assertDontSee('<a href="'.route('home', ['lang' => 'en']).'" class="flex items-center gap-3 text-lg font-semibold tracking-tight"', false);
    }

    public function test_robots_excludes_private_workspaces(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertSee('Allow: /$', false);
        $response->assertSee('Disallow: /admin/', false);
        $response->assertSee('Disallow: /account/', false);
        $response->assertSee('Disallow: /agency/', false);
        $response->assertSee('Disallow: /login', false);
        $response->assertSee('Sitemap: https://travelconnect.cm/sitemap.xml', false);
    }

    public function test_sitemap_contains_public_routes_in_xml_format(): void
    {
        config()->set('app.url', 'https://travelconnect.cm');
        Agency::factory()->create([
            'company_name' => 'Cameroon Trips',
            'verification_status' => VerificationStatus::VERIFIED,
        ]);
        Agency::factory()->create([
            'company_name' => 'Pending Cameroon Agency',
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('<loc>https://travelconnect.cm/</loc>', false);
        $response->assertSee('<loc>https://travelconnect.cm/how-it-works</loc>', false);
        $response->assertSee('<loc>https://travelconnect.cm/faq</loc>', false);
        $response->assertSee('<loc>https://travelconnect.cm/contact</loc>', false);
        $response->assertSee('<loc>https://travelconnect.cm/for-agencies</loc>', false);
        $response->assertSee('<loc>https://travelconnect.cm/agencies/cameroon-trips</loc>', false);
        $response->assertDontSee('pending-cameroon-agency');
    }

    public function test_verified_agency_profiles_are_publicly_indexable_without_private_contacts(): void
    {
        config()->set('app.url', 'https://travelconnect.cm');
        $agency = Agency::factory()->create([
            'company_name' => 'Cameroon Trips',
            'verification_status' => VerificationStatus::VERIFIED,
            'email' => 'private-contact@example.test',
            'phone' => '+237 600 000 111',
        ]);

        $response = $this->get(route('agency.show', ['slug' => 'cameroon-trips']));

        $response->assertOk()
            ->assertSee('<title>Cameroon Trips | Travel agency in Cameroon | TravelConnect</title>', false)
            ->assertSee('name="robots" content="index, follow"', false)
            ->assertSee('rel="canonical" href="https://travelconnect.cm/agencies/cameroon-trips"', false)
            ->assertSee($agency->description)
            ->assertDontSee($agency->email)
            ->assertDontSee($agency->phone);
    }

    public function test_unverified_agency_profiles_are_not_publicly_accessible(): void
    {
        $agency = Agency::factory()->create(['company_name' => 'Pending Cameroon Agency']);

        $this->get(route('agency.show', ['slug' => 'pending-cameroon-agency']))
            ->assertNotFound();
    }

    public function test_homepage_links_to_verified_agency_profiles(): void
    {
        $agency = Agency::factory()->create([
            'company_name' => 'Cameroon Trips',
            'verification_status' => VerificationStatus::VERIFIED,
            'description' => 'Small-group journeys led by local experts.',
            'address' => 'Douala, Cameroon',
            'trust_score' => 88,
        ]);
        $agency->countries()->attach(Country::factory()->create(['name' => 'Cameroon']));
        $agency->services()->attach(Service::factory()->create(['name' => 'Guided tours']));
        Review::factory()->create([
            'agency_id' => $agency->id,
            'rating' => 5,
            'status' => 'published',
            'is_hidden' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee(route('agency.show', ['slug' => 'cameroon-trips']), false)
            ->assertSee($agency->company_name)
            ->assertSee($agency->description)
            ->assertSee($agency->address)
            ->assertSee('Cameroon')
            ->assertSee('Guided tours')
            ->assertSee(__('messages.trust_score').': 88')
            ->assertSee(__('messages.view_agency_profile'))
            ->assertSee('data-favorite-toggle', false);
    }

    public function test_homepage_features_the_top_six_agencies_and_links_to_more_discovery(): void
    {
        $agencyNames = [];

        foreach (range(1, 7) as $rank) {
            $agencyNames[$rank] = sprintf('Ranked Agency %02d', $rank);

            Agency::factory()->create([
                'company_name' => $agencyNames[$rank],
                'verification_status' => VerificationStatus::VERIFIED,
                'trust_score' => $rank * 10,
            ]);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('data-carousel-mobile-only', false)
            ->assertSee('data-carousel-track', false)
            ->assertSee('data-carousel-prev', false)
            ->assertSee('data-carousel-next', false)
            ->assertSeeInOrder([
                $agencyNames[7],
                $agencyNames[6],
                $agencyNames[5],
                $agencyNames[4],
                $agencyNames[3],
                $agencyNames[2],
            ])
            ->assertDontSee($agencyNames[1])
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('register.traveler').'"', false);
    }

    public function test_public_agency_profile_shows_traveler_details_and_gates_account_actions(): void
    {
        $agency = Agency::factory()->create([
            'company_name' => 'Cameroon Trips',
            'verification_status' => VerificationStatus::VERIFIED,
        ]);
        $publishedPackage = Package::factory()->create([
            'agency_id' => $agency->id,
            'title' => 'Coastal Cameroon Escape',
            'status' => 'published',
        ]);
        PackageAvailability::create([
            'package_id' => $publishedPackage->id,
            'departure_date' => today()->addDays(30),
            'capacity' => 8,
            'status' => 'active',
        ]);
        AgencyExperience::create([
            'agency_id' => $agency->id,
            'image_path' => 'experiences/limbe-coast.jpg',
            'destination' => 'Limbe',
            'caption' => 'A day along the coast.',
            'alt_text' => 'Cameroon coastline',
            'published_at' => now(),
        ]);
        AgencyExperience::create([
            'agency_id' => $agency->id,
            'image_path' => 'experiences/draft.jpg',
            'destination' => 'Private destination',
            'caption' => 'Unpublished agency experience.',
            'alt_text' => 'Unpublished trip',
            'published_at' => null,
        ]);
        Review::factory()->create([
            'agency_id' => $agency->id,
            'rating' => 5,
            'comment' => 'A published traveler review.',
            'status' => 'published',
            'is_hidden' => false,
        ]);
        Review::factory()->create([
            'agency_id' => $agency->id,
            'comment' => 'An unpublished traveler review.',
            'status' => 'pending',
        ]);

        $this->get(route('agency.show', ['slug' => 'cameroon-trips']))
            ->assertOk()
            ->assertSee('data-agency-show', false)
            ->assertSee('Coastal Cameroon Escape')
            ->assertSee('Limbe')
            ->assertSee('A day along the coast.')
            ->assertSee('A published traveler review.')
            ->assertSee(route('login', ['lang' => 'en']), false)
            ->assertSee('data-authenticated="false"', false)
            ->assertDontSee('Unpublished agency experience.')
            ->assertDontSee('An unpublished traveler review.')
            ->assertDontSee('data-agency-review-form', false)
            ->assertDontSee('data-booking-modal-open aria-haspopup="dialog"', false);
    }
}
