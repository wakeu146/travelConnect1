<?php

namespace App\Http\Controllers;

use App\Support\TcGuideGreetingState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TcGuideGreetingController extends Controller
{
    public function dismiss(Request $request, TcGuideGreetingState $greetingState): JsonResponse
    {
        return response()->json([
            'delay_ms' => $greetingState->dismiss($request),
        ]);
    }
}
