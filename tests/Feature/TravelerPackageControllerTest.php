<?php

namespace Tests\Feature;

use App\Enums\PackageAvailabilityStatus;
use App\Enums\PackageStatus;
use App\Models\Agency;
use App\Models\Country;
use App\Models\Package;
use App\Models\PackageAvailability;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TravelerPackageControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_traveler_can_browse_published_packages_and_bookable_packages_open_the_booking_dialog(): void
    {
        $traveler = User::factory()->create(['role' => 'traveler']);
        $verifiedAgency = Agency::factory()->create([
            'company_name' => 'Highland Travel',
            'verification_status' => 'verified',
        ]);
        $japan = Country::factory()->create(['name' => 'Japan']);
        $verifiedAgency->countries()->attach($japan);
        $bookablePackage = $this->createPublishedPackage($verifiedAgency, 'Highland Escape', $japan->name);
        PackageAvailability::create([
            'package_id' => $bookablePackage->id,
            'departure_date' => today()->addDays(30),
            'capacity' => 12,
            'status' => PackageAvailabilityStatus::ACTIVE->value,
        ]);
        $packageWithoutDeparture = $this->createPublishedPackage($verifiedAgency, 'Coastal Retreat');

        $unverifiedAgency = Agency::factory()->create(['company_name' => 'Unverified Travel']);
        $hiddenPackage = $this->createPublishedPackage($unverifiedAgency, 'Hidden Adventure');
        $draftPackage = Package::factory()->create([
            'agency_id' => $verifiedAgency->id,
            'title' => 'Unpublished Adventure',
        ]);

        $response = $this->actingAs($traveler)->get(route('account.packages.index'));

        $response->assertOk()
            ->assertSee($bookablePackage->title)
            ->assertSee($packageWithoutDeparture->title)
            ->assertDontSee($hiddenPackage->title)
            ->assertDontSee($draftPackage->title)
            ->assertSee(route('account.packages.show', ['package' => $bookablePackage->id, 'lang' => 'en']))
            ->assertSee(route('bookings.store', ['package' => $bookablePackage->id, 'lang' => 'en']))
            ->assertSee('package-booking-'.$bookablePackage->id.'-catalog')
            ->assertSee('name="booking_modal_return" value="catalog"', false)
            ->assertDontSee(route('bookings.store', ['package' => $packageWithoutDeparture->id, 'lang' => 'en']))
            ->assertSeeInOrder([
                'href="'.route('account.saved', ['lang' => 'en']).'"',
                'href="'.route('account.packages.index', ['lang' => 'en']).'" aria-current="page"',
                'href="'.route('account.bookings', ['lang' => 'en']).'"',
            ], false);
    }

    public function test_a_traveler_can_view_package_details_and_open_the_booking_dialog(): void
    {
        $traveler = User::factory()->create(['role' => 'traveler']);
        $agency = Agency::factory()->create([
            'company_name' => 'Highland Travel',
            'verification_status' => 'verified',
        ]);
        $japan = Country::factory()->create(['name' => 'Japan']);
        $agency->countries()->attach($japan);
        $package = $this->createPublishedPackage($agency, 'Highland Escape', $japan->name);
        PackageAvailability::create([
            'package_id' => $package->id,
            'departure_date' => today()->addDays(30),
            'capacity' => 12,
            'status' => PackageAvailabilityStatus::ACTIVE->value,
        ]);

        $response = $this->actingAs($traveler)->get(route('account.packages.show', ['package' => $package->id]));

        $response->assertOk()
            ->assertSee($package->description)
            ->assertSee($agency->company_name)
            ->assertSee(route('agency.show', ['slug' => 'highland-travel', 'lang' => 'en']))
            ->assertSee(route('bookings.store', ['package' => $package->id, 'lang' => 'en']))
            ->assertSee('package-booking-'.$package->id.'-detail')
            ->assertSee('name="booking_modal_return" value="detail"', false)
            ->assertDontSee(route('account.bookings', ['package_id' => $package->id, 'lang' => 'en']))
            ->assertSee('aria-current="page" class="bg-[#f1f6f4] text-[#e76f51]', false);

        $this->actingAs($traveler)
            ->get(route('packages.show', ['package' => $package->id]))
            ->assertRedirect(route('account.packages.show', ['package' => $package->id, 'lang' => 'en']));

        $this->actingAs($traveler)
            ->get(route('bookings.create', ['package' => $package->id]))
            ->assertOk();
    }

    public function test_package_booking_dialog_returns_to_the_catalog_or_package_details(): void
    {
        $traveler = User::factory()->create(['role' => 'traveler']);
        $agency = Agency::factory()->create(['verification_status' => 'verified']);
        $catalogPackage = $this->createPublishedPackage($agency, 'Catalog Package');
        $detailsPackage = $this->createPublishedPackage($agency, 'Details Package');

        foreach ([
            [$catalogPackage, 'catalog', route('account.packages.index', ['lang' => 'en'])],
            [$detailsPackage, 'detail', route('account.packages.show', ['package' => $detailsPackage->id, 'lang' => 'en'])],
        ] as [$package, $returnTo, $expectedUrl]) {
            $availability = PackageAvailability::create([
                'package_id' => $package->id,
                'departure_date' => today()->addDays(30),
                'capacity' => 12,
                'status' => PackageAvailabilityStatus::ACTIVE->value,
            ]);

            $this->actingAs($traveler)
                ->post(route('bookings.store', ['package' => $package->id, 'lang' => 'en']), [
                    'booking_modal_package' => $package->id,
                    'booking_modal_return' => $returnTo,
                    'package_availability_id' => $availability->id,
                    'traveler_count' => 1,
                ])
                ->assertRedirect($expectedUrl)
                ->assertSessionHas('booking_success');
        }
    }

    public function test_package_catalog_is_limited_to_authenticated_travelers_and_published_packages(): void
    {
        $this->get(route('account.packages.index'))
            ->assertRedirect(route('login'));

        $agencyOwner = User::factory()->create(['role' => 'agency_owner']);

        $this->actingAs($agencyOwner)
            ->get(route('account.packages.index'))
            ->assertForbidden();

        $agency = Agency::factory()->create([
            'verification_status' => 'verified',
        ]);
        $draftPackage = Package::factory()->create(['agency_id' => $agency->id]);

        $this->actingAs(User::factory()->create(['role' => 'traveler']))
            ->get(route('account.packages.show', ['package' => $draftPackage->id]))
            ->assertNotFound();
    }

    private function createPublishedPackage(Agency $agency, string $title, string $destination = 'Japan'): Package
    {
        return Package::factory()->create([
            'agency_id' => $agency->id,
            'title' => $title,
            'destination' => $destination,
            'status' => PackageStatus::PUBLISHED->value,
            'published_at' => now(),
        ]);
    }
}
