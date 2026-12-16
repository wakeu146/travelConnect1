<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PackageStatus;
use App\Enums\PaymentStatus;
use App\Models\Agency;
use App\Models\Booking;
use App\Models\Country;
use App\Models\Package;
use App\Models\PackageAvailability;
use App\Models\User;
use App\Services\CountryCatalogueSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class AgencyPackageManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $countryCatalogue = Mockery::mock(CountryCatalogueSynchronizer::class);
        $countryCatalogue->shouldReceive('synchronize')->zeroOrMoreTimes()->andReturn(false);
        $this->app->instance(CountryCatalogueSynchronizer::class, $countryCatalogue);
    }

    public function test_agency_owner_can_view_own_packages_only(): void
    {
        $agency = Agency::factory()->create();
        $otherAgency = Agency::factory()->create();
        Package::factory()->create(['agency_id' => $agency->id, 'title' => 'Owned package']);
        Package::factory()->create(['agency_id' => $otherAgency->id, 'title' => 'Other package']);

        $response = $this->actingAs($agency->owner)->get(route('agency.packages.index'));

        $response->assertOk();
        $response->assertSee('Owned package');
        $response->assertDontSee('Other package');
        $response->assertSee('data-package-card=', false);
        $response->assertSee('data-package-cover', false);
        $response->assertSee('space-y-4', false);
        $response->assertSee('data-agency-search', false);
        $response->assertSee('order-last flex w-full min-w-0', false);
        $response->assertSee('data-package-delete-icon', false);
        $response->assertDontSee('rounded-xl', false);
    }

    public function test_agency_owner_search_returns_only_matching_packages_from_their_agency(): void
    {
        $agency = Agency::factory()->create();
        $otherAgency = Agency::factory()->create();
        Package::factory()->create(['agency_id' => $agency->id, 'title' => 'Coastal Escape']);
        Package::factory()->create(['agency_id' => $otherAgency->id, 'title' => 'Coastal Adventure']);
        Package::factory()->create(['agency_id' => $agency->id, 'title' => 'Mountain Retreat']);

        $response = $this->actingAs($agency->owner)
            ->get(route('agency.packages.index', ['search' => 'Coastal']));

        $response->assertOk()
            ->assertSee('Coastal Escape')
            ->assertDontSee('Coastal Adventure')
            ->assertDontSee('Mountain Retreat')
            ->assertSee('value="Coastal"', false);
    }

    public function test_package_status_filters_show_search_scoped_counts_and_keep_agency_scope(): void
    {
        $agency = Agency::factory()->create();
        $otherAgency = Agency::factory()->create();
        Package::factory()->create([
            'agency_id' => $agency->id,
            'title' => 'Coastal Draft',
            'status' => PackageStatus::DRAFT,
        ]);
        Package::factory()->create([
            'agency_id' => $agency->id,
            'title' => 'Coastal Published',
            'status' => PackageStatus::PUBLISHED,
        ]);
        Package::factory()->create([
            'agency_id' => $agency->id,
            'title' => 'Coastal Archived',
            'status' => PackageStatus::ARCHIVED,
        ]);
        Package::factory()->create([
            'agency_id' => $otherAgency->id,
            'title' => 'Coastal Other Agency',
            'status' => PackageStatus::PUBLISHED,
        ]);

        $response = $this->actingAs($agency->owner)->get(route('agency.packages.index', [
            'search' => 'Coastal',
            'status' => PackageStatus::PUBLISHED->value,
        ]));

        $response->assertOk()
            ->assertSee('Coastal Published')
            ->assertDontSee('Coastal Draft')
            ->assertDontSee('Coastal Archived')
            ->assertDontSee('Coastal Other Agency')
            ->assertSee('data-package-status-count="all">3</span>', false)
            ->assertSee('data-package-status-count="draft">1</span>', false)
            ->assertSee('data-package-status-count="published">1</span>', false)
            ->assertSee('data-package-status-count="archived">1</span>', false)
            ->assertSee('search=Coastal&amp;status=published', false);
    }

    public function test_package_management_shows_aggregated_live_capacity_for_future_departures(): void
    {
        $agency = Agency::factory()->create();
        $package = Package::factory()->for($agency)->create();
        $firstDeparture = PackageAvailability::create([
            'package_id' => $package->id,
            'departure_date' => now()->addMonths(2)->toDateString(),
            'capacity' => 10,
            'status' => 'active',
        ]);
        $secondDeparture = PackageAvailability::create([
            'package_id' => $package->id,
            'departure_date' => now()->addMonths(3)->toDateString(),
            'capacity' => 20,
            'status' => 'active',
        ]);
        $traveler = User::factory()->create(['role' => 'traveler']);

        foreach ([
            [$firstDeparture, BookingStatus::CONFIRMED, 3, null, 'TC-CAPACITY-001'],
            [$secondDeparture, BookingStatus::PENDING, 2, now()->addHour(), 'TC-CAPACITY-002'],
            [$secondDeparture, BookingStatus::CANCELLED, 6, null, 'TC-CAPACITY-003'],
        ] as [$departure, $bookingStatus, $travelerCount, $expiresAt, $reference]) {
            Booking::create([
                'agency_id' => $agency->id,
                'package_id' => $package->id,
                'package_availability_id' => $departure->id,
                'user_id' => $traveler->id,
                'booking_reference' => $reference,
                'status' => $bookingStatus,
                'payment_status' => PaymentStatus::UNPAID,
                'traveler_count' => $travelerCount,
                'unit_price' => $package->price_from,
                'total_amount' => $package->price_from * $travelerCount,
                'currency' => 'XAF',
                'expires_at' => $expiresAt,
            ]);
        }

        $response = $this->actingAs($agency->owner)->get(route('agency.packages.index'));

        $response->assertOk()
            ->assertSee('data-package-capacity="'.$package->id.'"', false)
            ->assertSee('5 reserved of 30 total seats')
            ->assertSee('25 left')
            ->assertSee('aria-valuenow="17"', false);
    }

    public function test_traveler_cannot_access_agency_package_routes(): void
    {
        $agency = Agency::factory()->create();
        $traveler = User::factory()->create(['role' => 'traveler']);
        $package = Package::factory()->create(['agency_id' => $agency->id]);

        $this->actingAs($traveler)->get(route('agency.packages.index'))->assertRedirect(route('dashboard', ['lang' => 'en']));
        $this->actingAs($traveler)->get(route('agency.packages.index', ['search' => 'package']))->assertRedirect(route('dashboard', ['lang' => 'en']));
        $this->actingAs($traveler)->get(route('agency.packages.edit', ['package' => $package->id]))->assertRedirect(route('dashboard', ['lang' => 'en']));
    }

    public function test_package_form_lists_only_destinations_assigned_to_the_agency(): void
    {
        $agency = Agency::factory()->create();
        $france = Country::factory()->create(['name' => 'France']);
        Country::factory()->create(['name' => 'Japan']);
        $agency->countries()->attach($france);

        $response = $this->followingRedirects()->actingAs($agency->owner)->get(route('agency.packages.create', ['lang' => 'en']));

        $response->assertOk()
            ->assertSee('<select name="destination"', false)
            ->assertSee('<option value="France"', false)
            ->assertSee('>France</option>', false)
            ->assertDontSee('<option value="Japan"', false);
    }

    public function test_removed_country_is_not_available_for_new_package_destinations(): void
    {
        $agency = Agency::factory()->create(['verification_status' => 'verified']);
        $removedCountry = Country::factory()->create(['name' => 'Japan', 'is_active' => false]);
        $agency->countries()->attach($removedCountry);

        $this->followingRedirects()->actingAs($agency->owner)
            ->get(route('agency.packages.create', ['lang' => 'en']))
            ->assertOk()
            ->assertDontSee('<option value="Japan"', false);

        $this->actingAs($agency->owner)
            ->from(route('agency.packages.create', ['lang' => 'en']))
            ->post(route('agency.packages.store', ['lang' => 'en']), [
                'title' => 'Japan Discovery',
                'summary' => 'A thoughtful journey through Japan',
                'destination' => 'Japan',
                'price_from' => 900,
                'duration_days' => 8,
                'status' => PackageStatus::DRAFT->value,
            ])
            ->assertRedirect(route('agency.packages.create', ['lang' => 'en']))
            ->assertSessionHasErrors('destination');

        $this->assertDatabaseMissing('packages', ['agency_id' => $agency->id, 'title' => 'Japan Discovery']);
    }

    public function test_agency_can_create_a_package_without_a_fixed_duration(): void
    {
        $agency = Agency::factory()->create(['verification_status' => 'verified']);
        $destination = Country::factory()->create(['name' => 'Japan']);
        $agency->countries()->attach($destination);

        $response = $this->actingAs($agency->owner)->post(route('agency.packages.store'), [
            'title' => 'Flexible Japan Stay',
            'summary' => 'A stay with a flexible length',
            'destination' => 'Japan',
            'price_from' => 900,
            'status' => PackageStatus::DRAFT->value,
        ]);

        $package = Package::query()->where('title', 'Flexible Japan Stay')->firstOrFail();

        $response->assertRedirect(route('agency.packages.edit', ['package' => $package->id]));
        $this->assertNull($package->duration_days);

        $this->actingAs($agency->owner)
            ->get(route('agency.packages.index'))
            ->assertSee(__('messages.flexible_duration'));
    }

    public function test_agency_can_clear_a_package_duration_when_updating_it(): void
    {
        $agency = Agency::factory()->create(['verification_status' => 'verified']);
        $package = Package::factory()->for($agency)->create(['duration_days' => 5]);

        $response = $this->actingAs($agency->owner)->put(route('agency.packages.update', ['package' => $package->id]), [
            'title' => $package->title,
            'summary' => $package->summary,
            'destination' => $package->destination,
            'price_from' => $package->price_from,
            'status' => PackageStatus::DRAFT->value,
        ]);

        $response->assertRedirect(route('agency.packages.edit', ['package' => $package->id]));
        $this->assertNull($package->fresh()->duration_days);
    }

    public function test_unverified_agency_sees_notice_and_cannot_create_package(): void
    {
        $agency = Agency::factory()->create(['verification_status' => 'pending']);
        $destination = Country::factory()->create(['name' => 'Japan']);
        $agency->countries()->attach($destination);
        $message = __('messages.agency_must_be_verified_to_create_packages', [], 'en');

        $this->followingRedirects()->actingAs($agency->owner)
            ->get(route('agency.packages.create', ['lang' => 'en']))
            ->assertSee($message)
            ->assertSee('<button type="submit" disabled', false);

        $response = $this->actingAs($agency->owner)->from(route('agency.packages.create', ['lang' => 'en']))
            ->post(route('agency.packages.store', ['lang' => 'en']), [
                'title' => 'Japan Discovery',
                'summary' => 'A thoughtful journey through Japan',
                'destination' => 'Japan',
                'price_from' => 900,
                'duration_days' => 8,
                'status' => PackageStatus::DRAFT->value,
            ]);

        $response->assertRedirect(route('agency.packages.create', ['lang' => 'en']))
            ->assertSessionHasErrors([
                'verification' => $message,
            ]);
        $this->assertDatabaseMissing('packages', ['agency_id' => $agency->id, 'title' => 'Japan Discovery']);
    }

    public function test_unverified_agency_cannot_duplicate_an_existing_package(): void
    {
        $agency = Agency::factory()->create(['verification_status' => 'pending']);
        $package = Package::factory()->create(['agency_id' => $agency->id]);
        $message = __('messages.agency_must_be_verified_to_create_packages', [], 'en');

        $this->followingRedirects()->actingAs($agency->owner)
            ->get(route('agency.packages.edit', ['package' => $package->id, 'lang' => 'en']))
            ->assertSee($message)
            ->assertSee('form="duplicate-package-form" disabled', false);

        $response = $this->actingAs($agency->owner)
            ->from(route('agency.packages.edit', ['package' => $package->id, 'lang' => 'en']))
            ->post(route('agency.packages.duplicate', ['package' => $package->id, 'lang' => 'en']));

        $response->assertRedirect(route('agency.packages.edit', ['package' => $package->id, 'lang' => 'en']))
            ->assertSessionHasErrors([
                'verification' => $message,
            ]);
        $this->assertSame(1, $agency->packages()->count());
    }

    public function test_agency_cannot_create_package_for_a_destination_it_does_not_serve(): void
    {
        $agency = Agency::factory()->create(['verification_status' => 'verified']);
        Country::factory()->create(['name' => 'Japan']);

        $response = $this->actingAs($agency->owner)->post(route('agency.packages.store'), [
            'title' => 'Japan Discovery',
            'summary' => 'A thoughtful journey through Japan',
            'destination' => 'Japan',
            'price_from' => 900,
            'duration_days' => 8,
            'status' => PackageStatus::DRAFT->value,
        ]);

        $response->assertSessionHasErrors('destination');
        $this->assertDatabaseMissing('packages', ['agency_id' => $agency->id, 'title' => 'Japan Discovery']);
    }

    public function test_agency_owner_cannot_view_or_edit_another_agencys_package(): void
    {
        $agencyA = Agency::factory()->create();
        $agencyB = Agency::factory()->create();
        $packageB = Package::factory()->create(['agency_id' => $agencyB->id]);

        $this->actingAs($agencyA->owner)
            ->get(route('agency.packages.edit', ['package' => $packageB->id]))
            ->assertForbidden();

        $this->actingAs($agencyA->owner)
            ->put(route('agency.packages.update', ['package' => $packageB->id]), [
                'title' => 'Hijack attempt',
                'summary' => 'Bad attempt',
                'description' => 'This should fail',
                'destination' => 'Paris',
                'price_from' => 1200,
                'duration_days' => 5,
                'status' => PackageStatus::DRAFT->value,
            ])
            ->assertForbidden();
    }

    public function test_package_can_be_created_updated_and_soft_deleted(): void
    {
        $agency = Agency::factory()->create(['verification_status' => 'verified']);
        $destination = Country::factory()->create(['name' => 'Switzerland']);
        $agency->countries()->attach($destination);

        $create = $this->actingAs($agency->owner)->post(route('agency.packages.store'), [
            'title' => 'Alpine Escape',
            'summary' => 'A scenic alpine journey',
            'description' => 'Beautiful trail and countryside.',
            'destination' => 'Switzerland',
            'price_from' => 1290,
            'duration_days' => 6,
            'status' => PackageStatus::DRAFT->value,
            'is_featured' => true,
        ]);

        $create->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('packages', ['title' => 'Alpine Escape', 'agency_id' => $agency->id, 'status' => PackageStatus::DRAFT->value]);

        $package = $agency->packages()->first();

        $update = $this->actingAs($agency->owner)->put(route('agency.packages.update', ['package' => $package->id]), [
            'title' => 'Alpine Escape Updated',
            'summary' => 'A refined alpine journey',
            'description' => 'Updated description',
            'destination' => 'Switzerland',
            'price_from' => 1490,
            'duration_days' => 7,
            'status' => PackageStatus::PUBLISHED->value,
            'is_featured' => false,
        ]);

        $update->assertRedirect();
        $package->refresh();
        $this->assertSame('Alpine Escape Updated', $package->title);
        $this->assertSame(PackageStatus::PUBLISHED->value, $package->status->value);
        $this->assertNotNull($package->published_at);

        $delete = $this->actingAs($agency->owner)->delete(route('agency.packages.destroy', ['package' => $package->id]));
        $delete->assertRedirect(route('agency.packages.index'));
        $this->assertSoftDeleted('packages', ['id' => $package->id]);
    }

    public function test_package_duplication_copies_content_and_images_but_not_departures_or_bookings(): void
    {
        Storage::fake('public');
        $agency = Agency::factory()->create(['verification_status' => 'verified']);
        $package = Package::factory()->create(['agency_id' => $agency->id, 'title' => 'Coastal Passage', 'status' => PackageStatus::PUBLISHED]);
        $imagePath = UploadedFile::fake()->image('coast.jpg')->store('package-images', 'public');
        $package->images()->create(['path' => $imagePath, 'caption' => 'Coast', 'is_primary' => true, 'sort_order' => 1]);
        PackageAvailability::create(['package_id' => $package->id, 'departure_date' => '2026-12-10', 'capacity' => 8, 'status' => 'active']);

        $response = $this->actingAs($agency->owner)->post(route('agency.packages.duplicate', ['package' => $package->id]));

        /** @var Package $duplicate */
        $duplicate = $agency->packages()->where('id', '!=', $package->id)->firstOrFail();
        $response->assertRedirect(route('agency.packages.edit', ['package' => $duplicate->id]));
        $this->assertSame('draft', $duplicate->status->value);
        $this->assertSame('Coastal Passage', $package->title);
        $this->assertSame('Copy of Coastal Passage', $duplicate->title);
        $this->assertCount(1, $duplicate->images);
        $this->assertNotSame($imagePath, $duplicate->images->first()->path);
        $this->assertTrue(Storage::disk('public')->exists($imagePath));
        $this->assertTrue(Storage::disk('public')->exists($duplicate->images->first()->path));
        $this->assertDatabaseMissing('package_availability', ['package_id' => $duplicate->id]);
        $this->assertDatabaseMissing('bookings', ['package_id' => $duplicate->id]);
    }

    public function test_agency_owner_cannot_duplicate_another_agencys_package(): void
    {
        $agency = Agency::factory()->create();
        $otherAgency = Agency::factory()->create();
        $otherPackage = Package::factory()->create(['agency_id' => $otherAgency->id]);

        $this->actingAs($agency->owner)
            ->post(route('agency.packages.duplicate', ['package' => $otherPackage->id]))
            ->assertForbidden();
    }

    public function test_package_images_require_valid_upload_and_primary_image_selection_is_enforced(): void
    {
        Storage::fake('public');
        $agency = Agency::factory()->create();
        $package = Package::factory()->create(['agency_id' => $agency->id]);

        $invalid = $this->actingAs($agency->owner)->post(route('agency.packages.images.store', ['package' => $package->id]), [
            'image' => UploadedFile::fake()->create('bad.txt', 10, 'text/plain'),
        ]);
        $invalid->assertSessionHasErrors('image');

        $first = UploadedFile::fake()->image('one.jpg');
        $second = UploadedFile::fake()->image('two.jpg');

        $this->actingAs($agency->owner)->post(route('agency.packages.images.store', ['package' => $package->id]), [
            'image' => $first,
            'caption' => 'First image',
            'is_primary' => true,
        ])->assertRedirect();

        $this->actingAs($agency->owner)->post(route('agency.packages.images.store', ['package' => $package->id]), [
            'image' => $second,
            'caption' => 'Second image',
            'is_primary' => true,
        ])->assertRedirect();

        $this->actingAs($agency->owner)
            ->get(route('agency.packages.edit', ['package' => $package->id]))
            ->assertOk()
            ->assertSee('data-package-image-delete-icon', false)
            ->assertSee(__('messages.image_upload_size_limit', ['size' => 4]))
            ->assertSee('data-max-file-size-bytes="4194304"', false)
            ->assertSee(Storage::disk('public')->url($package->fresh()->images()->where('caption', 'Second image')->firstOrFail()->path));

        $this->assertDatabaseHas('package_images', ['package_id' => $package->id, 'caption' => 'First image', 'is_primary' => false]);
        $this->assertDatabaseHas('package_images', ['package_id' => $package->id, 'caption' => 'Second image', 'is_primary' => true]);

        $this->assertCount(1, $package->fresh()->images()->where('is_primary', true)->get());

        $image = $package->fresh()->images()->first();
        $this->actingAs($agency->owner)
            ->delete(route('agency.packages.images.destroy', ['package' => $package->id, 'image' => $image->id]))
            ->assertRedirect();

        $this->assertDatabaseMissing('package_images', ['id' => $image->id]);
    }

    public function test_package_image_uses_configured_s3_disk_for_upload_display_and_deletion(): void
    {
        config(['filesystems.default' => 's3']);
        Storage::fake('public');
        Storage::fake('s3', ['url' => 'https://cdn.travelconnect.test']);
        $agency = Agency::factory()->create();
        $package = Package::factory()->for($agency)->create();

        $this->actingAs($agency->owner)
            ->post(route('agency.packages.images.store', ['package' => $package->id]), [
                'image' => UploadedFile::fake()->image('package-cover.jpg'),
                'is_primary' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $image = $package->fresh()->images()->firstOrFail();
        Storage::disk('s3')->assertExists($image->path);
        Storage::disk('public')->assertMissing($image->path);
        $imageUrl = $image->publicUrl();

        $this->assertStringStartsWith('https://cdn.travelconnect.test/package-images/', $imageUrl);
        $this->actingAs($agency->owner)
            ->get(route('agency.packages.edit', ['package' => $package->id]))
            ->assertSee('src="'.$imageUrl.'"', false);

        $this->actingAs($agency->owner)
            ->delete(route('agency.packages.images.destroy', ['package' => $package->id, 'image' => $image->id]))
            ->assertRedirect();

        Storage::disk('s3')->assertMissing($image->path);
        $this->assertDatabaseMissing('package_images', ['id' => $image->id]);
    }

    public function test_package_duplication_copies_images_on_the_disk_that_stores_them(): void
    {
        config(['filesystems.default' => 's3']);
        Storage::fake('public');
        Storage::fake('s3', ['url' => 'https://cdn.travelconnect.test']);
        $agency = Agency::factory()->create(['verification_status' => 'verified']);
        $package = Package::factory()->for($agency)->create();
        $imagePath = UploadedFile::fake()->image('coast.jpg')->store('package-images', 's3');
        $package->images()->create(['path' => $imagePath, 'caption' => 'Coast', 'is_primary' => true, 'sort_order' => 1]);

        $this->actingAs($agency->owner)
            ->post(route('agency.packages.duplicate', ['package' => $package->id]))
            ->assertRedirect();

        $duplicate = $agency->packages()->whereKeyNot($package->id)->firstOrFail();
        $duplicateImage = $duplicate->images()->firstOrFail();

        Storage::disk('s3')->assertExists($imagePath);
        Storage::disk('s3')->assertExists($duplicateImage->path);
        $this->assertNotSame($imagePath, $duplicateImage->path);
        $this->assertStringStartsWith('https://cdn.travelconnect.test/package-images/', $duplicateImage->publicUrl());
    }

    public function test_package_image_upload_rejects_files_over_four_megabytes_with_a_clear_message(): void
    {
        Storage::fake('public');
        $agency = Agency::factory()->create();
        $package = Package::factory()->create(['agency_id' => $agency->id]);

        $response = $this->actingAs($agency->owner)
            ->post(route('agency.packages.images.store', ['package' => $package->id]), [
                'image' => UploadedFile::fake()->image('oversized-package.jpg')->size(4097),
            ]);

        $response->assertSessionHasErrors([
            'image' => __('messages.image_upload_too_large', ['size' => 4]),
        ]);

        $this->assertDatabaseCount('package_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_verification_document_upload_redirects_to_profile_and_counts_toward_completion(): void
    {
        Storage::fake('public');
        $agency = Agency::factory()->create();
        $agency->update([
            'company_name' => 'Emma Travel',
            'description' => 'Travel company',
            'email' => 'hello@emmatravel.test',
            'phone' => '+33100000000',
            'address' => 'Paris',
            'website' => 'https://emmatravel.test',
            'logo_path' => 'agency-logos/logo.png',
            'cover_image_path' => 'agency-covers/cover.png',
        ]);
        $agency->countries()->sync([]);
        $agency->services()->sync([]);

        $response = $this->actingAs($agency->owner)
            ->post(route('agency.documents.store', ['lang' => 'en']), [
                'document' => UploadedFile::fake()->create('license.pdf', 100, 'application/pdf'),
            ]);

        $response->assertRedirect(route('agency.profile', ['lang' => 'en']));
        $this->assertDatabaseHas('agency_documents', ['agency_id' => $agency->id, 'type' => 'other']);

        $dashboard = $this->actingAs($agency->owner)->get(route('agency.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('100%');
    }

    public function test_profile_update_requires_auth_and_valid_agency_owner_session(): void
    {
        $agency = Agency::factory()->create();
        $traveler = User::factory()->create(['role' => 'traveler']);

        $this->actingAs($agency->owner)->put(route('agency.settings.update'), [
            'name' => 'Updated owner',
            'email' => $agency->owner->email,
            'company_name' => 'Updated agency',
            'description' => 'Updated copy',
            'license_number' => 'LIC-123',
            'address' => 'Paris',
            'phone' => '+237 600 000 000',
            'agency_phone' => '+237 699 000 001',
            'agency_email' => 'agency@example.com',
            'website' => 'https://example.com',
        ])->assertRedirect();

        $this->actingAs($traveler)
            ->put(route('agency.settings.update'), [
                'name' => 'Fake owner',
                'email' => $traveler->email,
                'company_name' => 'Wrong agency',
                'description' => 'Incorrect',
                'license_number' => 'LIC-999',
            ])
            ->assertRedirect(route('dashboard', ['lang' => 'en']));
    }
}
