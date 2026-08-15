<?php

namespace App\Http\Controllers\User\City;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\City;
use Illuminate\Http\JsonResponse;


class CityController extends Controller
{
    //
    private function resolveLanguage(Request $request): string
    {
        $lang = $request->header('Accept-Language', 'en');
        return in_array($lang, ['en', 'ar', 'ku']) ? $lang : 'en';
    }
    public function index(Request $request): JsonResponse 
    {
       $lang = $this->resolveLanguage($request);

       $cities = City::where('is_active', true)
       ->get()
       ->map(fn(City $city) => [
        'id' => $city->id,
        'name' => $city->{"name_{$lang}"},
        'delivery_fee' => $city->delivery_fee,
       ]);

       return response()->json(['cities' => $cities], 200);
    }
}
