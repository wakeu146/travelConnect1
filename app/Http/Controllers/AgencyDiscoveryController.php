<?php

namespace App\Http\Controllers;

use App\Enums\PackageStatus;
use App\Models\Agency;
use App\Models\Package;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AgencyDiscoveryController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'in:all,agencies,packages'],
        ]);
        $search = trim($validated['search'] ?? '');
        $type = $validated['type'] ?? 'all';

        if ($search !== '') {
            $agencies = collect();
            if ($type !== 'packages') {
                $agencyQuery = $this->agencyQuery();
                $this->applySearch($agencyQuery, $search);
                $agencies = $agencyQuery
                    ->orderByProximity($user->latitude, $user->longitude, $user->location)
                    ->orderByDesc('trust_score')
                    ->orderBy('company_name')
                    ->orderBy('id')
                    ->get();
            }

            $packages = collect();
            if ($type !== 'agencies') {
                $packages = $this->applyPackageSearch($this->publishedPackageQuery(Package::query()), $search)
                    ->with(['agency:id,company_name', 'images'])
                    ->orderByDesc('published_at')
                    ->orderBy('title')
                    ->orderBy('id')
                    ->get();
            }

            $savedAgencyIds = $user->favoriteAgencies()
                ->whereIn('agencies.id', $agencies->pluck('id'))
                ->pluck('agencies.id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            return view('discover', [
                'agencies' => $agencies,
                'packages' => $packages,
                'savedAgencyIds' => $savedAgencyIds,
                'searchResults' => true,
                'searchType' => $type,
                'searchTerm' => $search,
                'searchResultCount' => $agencies->count() + $packages->count(),
            ]);
        }

        $agencyQuery = $this->agencyQuery();

        $agencies = $agencyQuery
            ->orderByProximity($user->latitude, $user->longitude, $user->location)
            ->orderByDesc('trust_score')
            ->orderBy('company_name')
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();

        $savedAgencyIds = $user->favoriteAgencies()
            ->whereIn('agencies.id', $agencies->getCollection()->modelKeys())
            ->pluck('agencies.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return view('discover', [
            'agencies' => $agencies,
            'packages' => collect(),
            'savedAgencyIds' => $savedAgencyIds,
            'searchResults' => false,
            'searchType' => $type,
            'searchTerm' => '',
            'searchResultCount' => 0,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $request->merge([
            'search' => trim($request->string('search')->toString()),
            'type' => $request->string('type')->toString() ?: 'all',
        ]);
        $validated = $request->validate([
            'search' => ['required', 'string', 'min:1', 'max:100'],
            'type' => ['required', 'string', 'in:all,agencies,packages'],
        ]);
        $search = $validated['search'];
        $type = $validated['type'];

        $agencies = collect();
        if ($type !== 'packages') {
            $agencies = $this->agencyQuery()
                ->where(function (Builder $query) use ($search): void {
                    $this->applyNameSearch($query, $search);
                    $query->orWhereHas('packages', fn (Builder $packageQuery): Builder => $this
                        ->applyPackageSearch($this->publishedPackageQuery($packageQuery), $search));
                })
                ->orderByProximity($user->latitude, $user->longitude, $user->location)
                ->orderByDesc('trust_score')
                ->orderBy('company_name')
                ->orderBy('id')
                ->get();
        }

        $packages = collect();
        if ($type !== 'agencies') {
            $packages = $this->applyPackageSearch($this->publishedPackageQuery(Package::query()), $search)
                ->with(['agency:id,company_name', 'images'])
                ->orderByDesc('published_at')
                ->orderBy('title')
                ->orderBy('id')
                ->get();
        }

        $savedAgencyIds = $user
            ->favoriteAgencies()
            ->whereIn('agencies.id', $agencies->pluck('id'))
            ->pluck('agencies.id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $agencyData = $agencies->map(fn (Agency $agency): array => [
            'name' => $agency->company_name,
            'location' => $agency->address,
            'destinations' => $agency->countries->take(2)->pluck('name')->all(),
            'service' => $agency->services->first()?->name,
            'category' => $agency->services->first()?->name,
            'rating' => $agency->published_reviews_count > 0
                ? number_format((float) $agency->published_rating, 1)
                : null,
            'review_count' => $agency->published_reviews_count,
            'image_url' => $agency->logoUrl() ?? $agency->coverImageUrl(),
            'saved' => in_array((int) $agency->id, $savedAgencyIds, true),
            'url' => route('agency.show', [
                'slug' => Str::slug($agency->company_name),
                'lang' => app()->getLocale(),
            ]),
        ])->all();
        $packageData = $packages->map(function (Package $package): array {
            $primaryImage = $package->images->firstWhere('is_primary', true) ?? $package->images->first();

            return [
                'name' => $package->title,
                'destination' => $package->destination,
                'agency' => $package->agency->company_name,
                'image_url' => $primaryImage?->publicUrl(),
                'url' => route('agency.show', [
                    'slug' => Str::slug($package->agency->company_name),
                    'lang' => app()->getLocale(),
                ]).'#package-'.$package->id,
            ];
        })->all();

        return response()->json([
            'count' => $agencies->count() + $packages->count(),
            'cards_html' => view('discover.partials.search-results', [
                'agencies' => $agencies,
                'packages' => $packages,
                'savedAgencyIds' => $savedAgencyIds,
            ])->render(),
            'agencies' => $agencyData,
            'packages' => $packageData,
            'data' => $agencyData,
        ]);
    }

    private function applyNameSearch(Builder $query, string $search): Builder
    {
        return $query->whereRaw('LOWER(company_name) LIKE ?', ['%'.mb_strtolower($search).'%']);
    }

    private function agencyQuery(): Builder
    {
        return Agency::verified()
            ->with(['countries:id,name', 'services:id,name'])
            ->withCount(['reviews as published_reviews_count' => fn (Builder $query) => $query
                ->where('status', 'published')
                ->where('is_hidden', false)])
            ->withAvg(['reviews as published_rating' => fn (Builder $query) => $query
                ->where('status', 'published')
                ->where('is_hidden', false)], 'rating');
    }

    private function applySearch(Builder $query, string $search): Builder
    {
        $searchVariants = [$search];
        $searchCharacters = mb_strlen($search) <= 64
            ? (preg_split('//u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [])
            : [];

        for ($index = 0; $index < count($searchCharacters) - 1; $index++) {
            $transposedCharacters = $searchCharacters;
            [$transposedCharacters[$index], $transposedCharacters[$index + 1]] = [$transposedCharacters[$index + 1], $transposedCharacters[$index]];
            $searchVariants[] = implode('', $transposedCharacters);
        }

        return $query->where(function (Builder $query) use ($search, $searchVariants): void {
            foreach ($searchVariants as $searchVariant) {
                $query->orWhere('company_name', 'like', '%'.$searchVariant.'%');
            }

            $likeSearch = '%'.$search.'%';

            $query->orWhere('description', 'like', $likeSearch)
                ->orWhereHas('countries', fn (Builder $countryQuery) => $countryQuery->where('countries.name', 'like', $likeSearch))
                ->orWhereHas('services', fn (Builder $serviceQuery) => $serviceQuery->where('services.name', 'like', $likeSearch))
                ->orWhereHas('packages', fn (Builder $packageQuery): Builder => $this
                    ->applyPackageSearch($this->publishedPackageQuery($packageQuery), $search));
        });
    }

    private function publishedPackageQuery(Builder $query): Builder
    {
        return $query
            ->where('status', PackageStatus::PUBLISHED->value)
            ->whereHas('availabilities', fn (Builder $availabilityQuery): Builder => $availabilityQuery
                ->where('status', 'active')
                ->whereDate('departure_date', '>', today()->toDateString()))
            ->whereHas('agency', fn (Builder $agencyQuery): Builder => $agencyQuery->verified());
    }

    private function applyPackageSearch(Builder $query, string $search): Builder
    {
        $likeSearch = '%'.$search.'%';

        return $query->where(function (Builder $query) use ($likeSearch): void {
            $query->where('title', 'like', $likeSearch)
                ->orWhere('summary', 'like', $likeSearch)
                ->orWhere('description', 'like', $likeSearch)
                ->orWhere('destination', 'like', $likeSearch)
                ->orWhereHas('agency', fn (Builder $agencyQuery): Builder => $agencyQuery
                    ->where('company_name', 'like', $likeSearch));
        });
    }
}
