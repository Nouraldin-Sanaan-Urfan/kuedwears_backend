<?php

namespace App\Http\Controllers\User\Favorite;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FavoriteController extends Controller
{
    private function resolveLanguage(Request $request): string
    {
        $lang = $request->header('Accept-Language', 'en');

        return in_array($lang, ['en', 'ar', 'ku']) ? $lang : 'en';
    }

    public function showFavorites(Request $request): JsonResponse
    {
        $lang = $this->resolveLanguage($request);

        $favorites = Favorite::where('user_id', $request->user()->id)->with("item:id,name_{$lang},image_url")->get();
        $items = $favorites->map(fn($favorite) => [
            'favorite_id' => $favorite->id,
            'item_id' => $favorite->item_id,
            'name' => $favorite->item->{"name_{$lang}"},
            'image_url' => $favorite->item->image_url,
        ]);

        return response()->json([
            'data' => $items,
        ],200);
    }

    public function toggleFavorite(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'item_id' => 'required|exists:items,id',
        ]);


        if($validator->fails()) {
            return response()->json(['error' => $validator->errors()],422);
        }

        $favorite = Favorite::where('user_id', $request->user()->id)->where('item_id', $request->item_id)->first();

        if($favorite) {
            $favorite->delete();
        } else {
            Favorite::create(['user_id' => $request->user()->id, 'item_id' => $request->item_id]);
        }

        return response()->json([
            'message' => 'Favorite toggled successfully',
        ],200);
    }
}
