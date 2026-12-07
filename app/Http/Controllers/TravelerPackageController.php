<?php

namespace App\Http\Controllers;

use App\Enums\PackageAvailabilityStatus;
use App\Enums\PackageStatus;
use App\Models\Package;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class TravelerPackageController extends Controller
{
    public function index(): View
    {
        $packages = $this->publishedPackages()
            ->with([
                'agency:id,company_name',
                'images',
                'availabilities' => fn (Builder|Relation $query): Builder|Relation => $this->upcomingAvailabilities($query),
            ])
            ->orderByDesc('published_at')
            ->orderBy('title')
            ->paginate(12);

        return view('account.packages.index', compact('packages'));
    }

    public function show(Package $package): View
    {
        $package = $this->publishedPackages()
            ->with([
                'agency:id,company_name',
                'images',
                'availabilities' => fn (Builder|Relation $query): Builder|Relation => $this->upcomingAvailabilities($query),
            ])
            ->whereKey($package->getKey())
            ->firstOrFail();

        return view('account.packages.show', compact('package'));
    }

    private function publishedPackages(): Builder
    {
        return Package::query()
            ->where('status', PackageStatus::PUBLISHED->value)
            ->whereHas('agency', fn (Builder $query): Builder => $query->verified());
    }

    private function upcomingAvailabilities(Builder|Relation $query): Builder|Relation
    {
        return $query
            ->where('status', PackageAvailabilityStatus::ACTIVE->value)
            ->whereDate('departure_date', '>', today()->toDateString())
            ->orderBy('departure_date');
    }
}
