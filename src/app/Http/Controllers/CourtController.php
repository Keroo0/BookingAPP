<?php

namespace App\Http\Controllers;

use App\Models\Court;
use Illuminate\Http\JsonResponse;

class CourtController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(Court::active()->orderBy('name')->get([
            'id', 'name', 'is_active', 'opens_at', 'closes_at', 'weekday_rate', 'weekend_rate',
        ]));
    }
}
