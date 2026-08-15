<?php

namespace App\Http\Controllers\User\Cart;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Item;

class CartController extends Controller
{
    private function resolveLanguage(Request $request): string
    {
        $lang = $request->header('Accept-Language', 'en');

        return in_array($lang, ['en', 'ar', 'ku']) ? $lang : 'en';
    }

    public function showCart(Request $request): JsonResponse
    {
        $lang = $this->resolveLanguage($request);

        $cart = Cart::firstOrCreate(['user_id' => $request->user()->id]);

        $items = $cart->cartItems()
            ->with(["item:id,name_{$lang},price,image_url"])
            ->get()
            ->map(fn ($cartItem) => [
                'cart_item_id' => $cartItem->id,
                'item_id' => $cartItem->item_id,
                'name' => $cartItem->item->{"name_{$lang}"},
                'price' => $cartItem->item->price,
                'image_url' => $cartItem->item->itemImages->first()->image_url,
                'customization_options' => $cartItem->customization_options,
            ]);

        return response()->json([
            'data' => $items,
            'total_price' => $items->sum('price'),
        ]);
    }

    // public function toggleCart(Request $request): JsonResponse
    // {
    //     $validator = Validator::make($request->all(), [
    //         'item_id' => 'required|integer|exists:items,id',
    //         'customization_options' => 'nullable|string',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json(['error' => $validator->errors()], 422);
    //     }

    //     $cart = Cart::firstOrCreate(['user_id' => $request->user()->id]);

    //     $existingItem = $cart->cartItems()->where('item_id', $request->item_id)->first();

    //     if ($existingItem) {
    //         $existingItem->delete();

    //         return response()->json(['message' => 'Item removed from cart'],200);
    //     }

    //     $cart->cartItems()->create([
    //         'item_id' => $request->item_id,
    //         'customization_options' => $request->customization_options,
    //     ]);
    //     $favorite = Favorite::where('user_id', $request->user()->id)->where('item_id', $request->item_id)->first();

    //     if($favorite) {
    //         $favorite->delete();
    //     }

    //     return response()->json(['message' => 'Item added to cart'], 201);
    // }

    public function addCartItem(Request $request) :JsonResponse {
        $validator = Validator::make($request->all(), [
            'item_id' => 'required|integer',
            'customization_options' => 'nullable|string',
            // 'item_price' => 'required|numeric|min:0',
        ]);
        if($validator->fails()) {
            return response()->json(['error' => $validator->errors()],422);
        }
        
        $cart = Cart::firstOrCreate(['user_id' => $request->user()->id]);
        $item = Item::find($request->item_id);
        if(!$item) {
            return response()->json(['error' => 'Item not found'],404);
        }
        if($item->is_active == false) {
            return response()->json(['error' => 'Item is not active'],400);
        }
        $cartItem = CartItem::create([
            'cart_id' => $cart->id,
            'item_id' => $request->item_id,
            'customization_options' => $request->customization_options,
        ]);
        return response()->json(['message' => 'Cart item added successfully', 'data' => $cartItem],201);
    }
    //! this one is for deleting a cart item
    public function deleteCartItem(Request $request) : JsonResponse {
        $validator = Validator::make($request->all(), [
            'cart_item_id' => 'required|integer',
        ]);
        if($validator->fails()) {
            return response()->json(['error' => $validator->errors()],422);
        }
        $cart = Cart::firstOrCreate(['user_id' => $request->user()->id]);

        $cartItem = $cart->cartItems()->where('id', $request->cart_item_id)->first();

        if(!$cartItem) {
            return response()->json(['error' => 'Cart item not found'],404);
        }
        $cartItem->delete();
        return response()->json(['message' => 'Cart item deleted successfully'],200);
    }


    //! this one is for updating the customization options of an item in the cart
    public function updateCartItem(Request $request) : JsonResponse {
        $validator = Validator::make($request->all(), [
            'cart_item_id' => 'required|integer|exists:cart_items,id',
            'customization_options' => 'nullable|string',
        ]);

        if($validator->fails()) {
            return response()->json(['error' => $validator->errors()],422);
        }

        $cart = Cart::firstOrCreate(['user_id' => $request->user()->id]);

        $cartItem = $cart->cartItems()->where('id', $request->cart_item_id)->first();

        if(!$cartItem) {
            return response()->json(['error' => 'Cart item not found'],404);
        }
        //* $item = Item::find($request->item_id);
        //* if($item->is_active == false) {
        //*     return response()->json(['error' => 'Item is not active'],400);
        //* }

        $cartItem->update([
            'customization_options' => $request->customization_options,
        ]);

        return response()->json(['message' => 'Cart item updated successfully'],200);
    }

    //! this one is for deleting the cart
    public function deleteCart(Request $request) : JsonResponse {
        $user = $request->user();

        $cart = $user->cart;

        if(!$cart) {
            return response()->json(['error' => 'Cart not found'],404);
        }
        //! we dont need this because we have on cascade delete on the cart items table
        // $cartItems = $cart->cartItems;

        // foreach($cartItems as $cartItem) {
        //     $cartItem->delete();
        // }

        $cart->delete();

        return response()->json(['message' => 'Cart deleted successfully'],200);
    }
}
