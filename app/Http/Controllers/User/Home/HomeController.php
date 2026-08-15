<?php

namespace App\Http\Controllers\User\Home;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Item;
use Illuminate\Support\Facades\Validator;
use App\Models\Category;


class HomeController extends Controller
{
    private function resolveLanguage(Request $request): string
    {
        $lang = $request->header('Accept-Language', 'en');

        return in_array($lang, ['en', 'ar', 'ku']) ? $lang : 'en';
    }

    public function mostSoldItems() : JsonResponse {
        $items = Item::query()
        ->withCount('orderItems as sold_count')
        ->orderByDesc('sold_count')
        ->limit(5)
        ->get(['id','image_url'])
        ->map(fn($item) => [
            'item_id' => $item->id,
            'image_url' => $item->image_url,
        ]);


        return response()->json([
            'message' => 'Most sold items fetched successfully',
            'items' => $items,
        ]);
    }

    public function home(Request $request) : JsonResponse {

        $lang = $this->resolveLanguage($request);

        $categories = Category::query()
        ->orderBy('created_at', 'desc')
        ->get()
        ->map(fn(Category $q) : array => [
            'id' => $q->id,
            'name' => $q->{"name_{$lang}"},
            'description' => $q->{"description_{$lang}"},
            'image_url' => $q->image_url,
        ]);

        return response()->json([
            'message' => 'Home data fetched successfully',
            'categories' => $categories,
        ]);
    }

    public function getItems(Request $request) : JsonResponse {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|integer|exists:categories,id',
        ]);

        if($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $lang = $this->resolveLanguage($request);

        $items = Item::query()
        ->where('category_id', $request->category_id)
        ->with(['itemImages' => fn($q) => $q->orderBy('id')])
        ->orderByDesc('created_at')
        ->get()
        ->map(fn(Item $item) : array => [
            'id' => $item->id,
            'name' => $item->{"name_{$lang}"},
            'description' => $item->{"description_{$lang}"},
            'image_url' => $item->itemImages->first()->image_url,
            'price' => $item->price,
            'color' => $item->color,
            'size' => $item->size,
            'is_active' => $item->is_active,
        ]);

        return response()->json([
            'message' => 'Items fetched successfully',
            'items' => $items,
        ]);
    }

    public function getItem(Request $request) : JsonResponse {
        $validator = Validator::make($request->all(), [
            'item_id' => 'required|integer|exists:items,id',
        ]);

        if($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $lang = $this->resolveLanguage($request);

        $item = Item::query()
            ->whereKey($request->integer('item_id'))
            ->with(['itemImages' => fn ($q) => $q->orderBy('id')])
            ->firstOrFail();

        return response()->json([
            'message' => 'Item fetched successfully',
            'item' => [
                'id' => $item->id,
                'name' => $item->{"name_{$lang}"},
                'description' => $item->{"description_{$lang}"},
                'image_url' => $item->itemImages->pluck('image_url')->values()->all(),
                'price' => $item->price,
                'color' => $item->color,
                'size' => $item->size,
                'is_active' => $item->is_active,
            ],
        ]);
    }
}
