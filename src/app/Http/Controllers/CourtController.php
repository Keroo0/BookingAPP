<?php

namespace App\Http\Controllers;

use App\Models\Court;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CourtController extends Controller
{
    public function __invoke(Request $request): JsonResponse|Response
    {
        $courts = Court::active()->orderBy('name')->get([
            'id', 'name', 'is_active', 'opens_at', 'closes_at', 'weekday_rate', 'weekend_rate',
        ]);

        if ($request->expectsJson()) {
            return response()->json($courts);
        }

        return Inertia::render('Courts', [
            'role' => $request->user()?->role ?? 'guest',
            'courts' => $courts,
        ]);
    }
}
