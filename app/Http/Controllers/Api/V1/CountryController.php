<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Country;
use Illuminate\Http\JsonResponse;

class CountryController extends Controller
{
    public function index(): JsonResponse
    {
        $countries = Country::query()
            ->withCount('films as filmCount')
            ->orderBy('id')
            ->get()
            ->map(function (Country $country) {
                return [
                    'id' => $country->id,
                    'name' => $country->name,
                    'filmCount' => (int) ($country->filmCount ?? 0),
                ];
            })
            ->values();

        return response()->json([
            'countries' => $countries,
        ], 200);
    }
}