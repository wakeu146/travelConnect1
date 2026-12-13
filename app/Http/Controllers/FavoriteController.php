<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FavoriteController extends Controller
{
    public function toggle(Request $request, string $slug): JsonResponse
    {
        abort_unless($request->user()->isTraveler(), 403);

        $agencySlug = Str::slug($slug);
        $agency = Agency::query()
            ->where('operating_status', 'active')
            ->get(['id', 'company_name'])
            ->first(fn (Agency $candidate): bool => Str::slug($candidate->company_name) === $agencySlug);

        abort_if($agency === null, 404);

        $favorite = $request->user()->favorites()->where('agency_id', $agency->id)->first();

        if ($favorite) {
            $favorite->delete();
            $saved = false;
        } else {
            $request->user()->favorites()->create(['agency_id' => $agency->id]);
            $saved = true;
        }

        return response()->json(['saved' => $saved]);
    }
}
