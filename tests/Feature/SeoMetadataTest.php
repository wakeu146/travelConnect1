<?php

namespace Tests\Feature;

use App\Enums\PackageStatus;
use App\Enums\VerificationStatus;
use App\Models\Agency;
use App\Models\AgencyExperience;
use App\Models\Country;
use App\Models\Package;
use App\Models\PackageAvailability;
use App\Models\PackageImage;
use App\Models\Review;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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
        $response->assertDontSee('travelconnect-Xmas', false);
        $response->assertSee('property="og:image:width" content="570"', false);
        $response->assertSee('property="og:image:height" content="217"', false);
        $response->assertSee('name="robots" content="index, follow"', false);
        $response->assertSee('rel="icon" type="image/png" href="https://travelconnect.cm/images/logos/travelconnect-square.png" sizes="192x192"', false);
        $response->assertDontSee('href="https://travelconnect.cm/favicon.ico"', false);
        $faviconPath = public_path('images/logos/travelconnect-square.png');
        $this->assertFileExists($faviconPath);

        $favicon = imagecreatefrompng($faviconPath);
        $this->assertSame(127, imagecolorsforindex($favicon, imagecolorat($favicon, 0, 0))['alpha']);
        $this->assertSame(127, imagecolorsforindex($favicon, imagecolorat($favicon, 96, 96))['alpha']);
        imagedestroy($favicon);

        $response->assertSee('images/destinations/new-york.jpg', false);
    }

    public function test_homepage_uses_and_highlights_the_browser_french_locale_when_no_saved_locale_exists(): void
    {
        $response = $this->withHeader('Accept-Language', 'fr-CA,fr;q=0.9,en;q=0.8')
            ->get(route('home'));

        $response->assertOk()
            ->assertSee('<html lang="fr">', false)
            ->assertSessionHas('locale', 'fr');

        preg_match_all('/<a\b[^>]*data-lang="fr"[^>]*>/s', $response->getContent(), $frenchButtons);
        preg_match_all('/<a\b[^>]*data-lang="en"[^>]*>/s', $response->getContent(), $englishButtons);

        $this->assertCount(2, $frenchButtons[0]);
        $this->assertCount(2, array_filter(
            $frenchButtons[0],
            fn (string $button): bool => str_contains($button, 'bg-[#173042]')
        ));
        $this->assertCount(0, array_filter(
            $englishButtons[0],
            fn (string $button): bool => str_contains($button, 'bg-[#173042]')
        ));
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
        $response->assertDontSee('href="'.asset('favicon.ico').'"', false);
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
            ->assertSee('name="description" content="Verified agency. Explore Cameroon Trips on TravelConnect', false)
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
        $agency->countries()->attach(Country::factory()->create(['name' => 'Not On Homepage']));
        $agency->services()->attach(Service::factory()->create(['name' => 'Not On Homepage Service']));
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
            ->assertSee('images/verified-badge.png')
            ->assertSee($agency->address)
            ->assertSee('5.0')
            ->assertSee('★')
            ->assertDontSee('1 traveler rating')
            ->assertSee(__('messages.verified_agency_badge'))
            ->assertSee($agency->description)
            ->assertDontSee('Not On Homepage')
            ->assertDontSee('Not On Homepage Service')
            ->assertDontSee(__('messages.trust_score').': 88')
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

    public function test_homepage_shows_the_top_six_published_destinations_with_relevant_images_and_agency_links(): void
    {
        Storage::fake('public');

        $agency = Agency::factory()->create([
            'company_name' => 'Limbe Coast Travel',
            'verification_status' => VerificationStatus::VERIFIED,
        ]);
        $limbePackage = Package::factory()->for($agency)->create([
            'destination' => 'Limbe',
            'status' => PackageStatus::PUBLISHED,
            'published_at' => now(),
        ]);
        Package::factory()->for($agency)->create([
            'destination' => 'Limbe',
            'status' => PackageStatus::PUBLISHED,
            'published_at' => now(),
        ]);

        foreach (['Buea', 'Dschang', 'Douala', 'Kribi', 'Paris', 'Yaounde'] as $destination) {
            Package::factory()->for($agency)->create([
                'destination' => $destination,
                'status' => PackageStatus::PUBLISHED,
                'published_at' => now(),
            ]);
        }

        Package::factory()->for($agency)->create([
            'destination' => 'Draft Destination',
            'status' => PackageStatus::DRAFT,
        ]);
        Package::factory()->create([
            'destination' => 'Unverified Destination',
            'status' => PackageStatus::PUBLISHED,
            'published_at' => now(),
        ]);

        $imagePath = 'destination-images/limbe.jpg';
        Storage::disk('public')->put($imagePath, 'package image');
        PackageImage::create([
            'package_id' => $limbePackage->id,
            'path' => $imagePath,
            'caption' => 'Limbe coastline',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder([
                '2 trips available',
                'Limbe',
                '1 trip available',
                'Buea',
                '1 trip available',
                'Douala',
                '1 trip available',
                'Dschang',
                '1 trip available',
                'Kribi',
                '1 trip available',
                'Paris',
            ])
            ->assertSee('href="#destinations"', false)
            ->assertSee('href="'.route('destinations.show', ['destination' => 'Limbe']).'"', false)
            ->assertSee('storage/'.$imagePath, false)
            ->assertSee(asset('images/destinations/paris.jpg'), false)
            ->assertSee('data-destination-image-fallback="true"', false)
            ->assertDontSee('Yaounde')
            ->assertDontSee('Draft Destination')
            ->assertDontSee('Unverified Destination');

        $this->get(route('destinations.show', ['destination' => 'Limbe']))
            ->assertOk()
            ->assertSee($agency->company_name)
            ->assertSee($limbePackage->title);
    }

    public function test_homepage_rotates_covers_from_the_five_newest_published_trips_per_destination(): void
    {
        Storage::fake('public');

        $agency = Agency::factory()->create([
            'company_name' => 'Limbe Coast Travel',
            'verification_status' => VerificationStatus::VERIFIED,
        ]);
        $expectedImagePaths = [];
        $oldestImagePath = null;

        foreach (range(1, 6) as $tripNumber) {
            $package = Package::factory()->for($agency)->create([
                'destination' => 'Limbe',
                'status' => PackageStatus::PUBLISHED,
                'published_at' => now()->subDays($tripNumber),
            ]);

            if ($tripNumber === 1) {
                continue;
            }

            $imagePath = 'destination-images/limbe-trip-'.$tripNumber.'.jpg';

            Storage::disk('public')->put($imagePath, 'package image');
            PackageImage::create([
                'package_id' => $package->id,
                'path' => $imagePath,
                'caption' => 'Limbe trip '.$tripNumber,
                'is_primary' => true,
                'sort_order' => 0,
            ]);

            if ($tripNumber < 6) {
                $expectedImagePaths[] = $imagePath;
            } else {
                $oldestImagePath = $imagePath;
            }
        }

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('data-destination-image-rotator', false)
            ->assertSeeInOrder(array_map(
                fn (string $imagePath): string => 'storage/'.$imagePath,
                $expectedImagePaths
            ))
            ->assertDontSee('storage/'.$oldestImagePath, false);

        $this->assertSame(4, substr_count($response->getContent(), 'data-destination-image-slide'));
    }

    public function test_destination_page_lists_published_trips_from_all_verified_agencies(): void
    {
        $firstAgency = Agency::factory()->create([
            'company_name' => 'China Discovery Travel',
            'verification_status' => VerificationStatus::VERIFIED,
        ]);
        $secondAgency = Agency::factory()->create([
            'company_name' => 'Great Wall Journeys',
            'verification_status' => VerificationStatus::VERIFIED,
        ]);
        $firstPackage = Package::factory()->for($firstAgency)->create([
            'title' => 'Beijing City Highlights',
            'destination' => 'China',
            'status' => PackageStatus::PUBLISHED,
            'published_at' => now(),
        ]);
        $secondPackage = Package::factory()->for($secondAgency)->create([
            'title' => 'Great Wall Adventure',
            'destination' => 'China',
            'status' => PackageStatus::PUBLISHED,
            'published_at' => now(),
        ]);
        Package::factory()->for($firstAgency)->create([
            'title' => 'Unpublished China Draft',
            'destination' => 'China',
            'status' => PackageStatus::DRAFT,
        ]);
        Package::factory()->create([
            'title' => 'Unverified China Offer',
            'destination' => 'China',
            'status' => PackageStatus::PUBLISHED,
            'published_at' => now(),
        ]);

        $this->get(route('destinations.show', ['destination' => 'China']))
            ->assertOk()
            ->assertSee('rel="canonical" href="'.route('destinations.show', ['destination' => 'China']).'"', false)
            ->assertSee('Trips in China')
            ->assertSee($firstPackage->title)
            ->assertSee($secondPackage->title)
            ->assertSee($firstAgency->company_name)
            ->assertSee($secondAgency->company_name)
            ->assertSee('2 trips available')
            ->assertSee('href="'.route('agency.show', ['slug' => 'china-discovery-travel']).'#package-'.$firstPackage->id.'"', false)
            ->assertSee('href="'.route('agency.show', ['slug' => 'great-wall-journeys']).'#package-'.$secondPackage->id.'"', false)
            ->assertDontSee('Unpublished China Draft')
            ->assertDontSee('Unverified China Offer');
    }

    public function test_destination_page_returns_not_found_without_published_trips_from_verified_agencies(): void
    {
        $this->get(route('destinations.show', ['destination' => 'Atlantis']))
            ->assertNotFound();
    }

    public function test_homepage_hides_destinations_when_no_verified_agency_has_published_trips(): void
    {
        $verifiedAgency = Agency::factory()->create([
            'verification_status' => VerificationStatus::VERIFIED,
        ]);
        Package::factory()->for($verifiedAgency)->create([
            'destination' => 'Draft Destination',
            'status' => PackageStatus::DRAFT,
        ]);
        Package::factory()->create([
            'destination' => 'Unverified Destination',
            'status' => PackageStatus::PUBLISHED,
            'published_at' => now(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="destinations"', false)
            ->assertSee('href="'.route('login').'" class="mt-9 inline-flex bg-[#e76f51] px-6 py-3.5 text-sm font-bold text-white"', false);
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
