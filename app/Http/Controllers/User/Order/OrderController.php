<?php

namespace App\Http\Controllers\User\Order;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Order;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\OrderItem;
use App\Models\Coupon;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;


class OrderController extends Controller
{
    private function resolveLanguage(Request $request) :string {
        $lang = $request->header('Accept-Language', 'en');

        return in_array($lang, ['en', 'ar', 'ku']) ? $lang : 'en';
    }

    public function createOrder(Request $request) :JsonResponse {

        $validator = Validator::make($request->all(), [
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'address' => 'required|string|max:255',
            'city_id' => 'required|exists:cities,id',
            'coupon_id' => 'nullable|exists:coupons,id',
        ]);


        if($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $user = $request->user();



        $cart = $user->cart;

        if (!$cart) {
            return response()->json([
                'message' => 'Cart not found',
            ], 404);
        }

        $cart->load('cartItems.item');
        // check if the cart is empty
        if($cart->cartItems->isEmpty()) {
            return response()->json([
                'message' => 'Cart is empty',
            ], 400);
        }

        //! this old code is not correct because it does not take into account the discount
        // $totalPrice = $cart->cartItems->sum(function($cartItem) {
        //     return $cartItem->item->price;
        // });

        $itemPrices = $cart->cartItems->map(function($cartItem){
            $item = $cartItem->item;
            $effectivePrice = $item->price * (1 - $item->discount / 100);
            return round($effectivePrice, 2);
        });

        $subtotal = $itemPrices->sum();

        //? delivery fee from city 
        $city = \App\Models\City::find($validated['city_id']);
        $deliveryFee = $city->delivery_fee;

        //? calculate the discount coupon
        $coupon = null;
        $discountAmount = 0;

        if(!empty($validated['coupon_id'])) {  
            $coupon = Coupon::find($validated['coupon_id']);
            if (!$coupon || !$coupon->isValid($subtotal)) {
                return response()->json(['message' => 'Coupon is no longer valid'], 422);
            }
            $discountAmount = $coupon->calculateDiscount($subtotal);
        }

        $totalPrice = round($subtotal + $deliveryFee - $discountAmount, 2);


        //! this one is old one 
        // $order = DB::transaction(function () use ($user, $cart, $totalPrice, $validated) {
        //     $order = Order::create([
        //         'user_id' => $user->id,
        //         'status' => 'pending',
        //         'total_price' => $totalPrice,
        //         'latitude' => $validated['latitude'] ?? null,
        //         'longitude' => $validated['longitude'] ?? null,
        //         'address' => $validated['address'],
        //     ]);
        //     foreach($cart->cartItems as $cartItem) {
        //         OrderItem::create([
        //             'order_id' => $order->id,
        //             'item_id' => $cartItem->item_id,
        //             'customization_options' => $cartItem->customization_options,
        //             'item_price' => $cartItem->item->price,
        //         ]);
        //     }
        //     $cart->delete();
        //     return $order;
        // });

        $order = DB::transaction(function () use ($user, $cart, $validated, $itemPrices, $subtotal, $deliveryFee, $discountAmount, $totalPrice, $coupon) {
            $order = Order::create([
                'user_id'         => $user->id,
                'city_id'         => $validated['city_id'],
                'coupon_id'       => $coupon?->id,
                'status'          => 'pending',
                'total_price'     => $totalPrice,
                'delivery_fee'    => $deliveryFee,
                'discount_amount' => $discountAmount,
                'latitude'        => $validated['latitude'] ?? null,
                'longitude'       => $validated['longitude'] ?? null,
                'address'         => $validated['address'],
            ]);
            foreach ($cart->cartItems as $index => $cartItem) {
                OrderItem::create([
                    'order_id'             => $order->id,
                    'item_id'              => $cartItem->item_id,
                    'customization_options'=> $cartItem->customization_options,
                    'item_price'           => $itemPrices[$index], // snapshot of discounted price
                ]);
            }

            $cart->delete();
            return $order;
        });

        return response()->json(['message' => 'Order created successfully'], 201);
    }

    //     return response()->json([
    //         'message' => 'Order created successfully'
    //     ], 201);
    // }

    public function getOrders(Request $request) : JsonResponse {
        $lang = $this->resolveLanguage($request);
        $user = $request->user();

        $orders = Order::where('user_id' , $user->id)
        ->with(["orderItems.item:id,name_{$lang},price,image_url"])
        ->latest()
        ->get()
        ->map(
            fn($order) => [
                'order_id' => $order->id,
                'total_price' => $order->total_price,
                'status' => $order->status,
                'created_at' => $order->created_at,
                'items' => $order->orderItems->map(fn($item) => [
                    'item_id' => $item->item_id,
                    'name' => $item->item->{"name_{$lang}"},
                    'price' => $item->item_price,
                    'image_url' => $item->item->image_url,
                    'customization_options' => $item->customization_options,
                ]),
            ]
        );

        return response()->json([
            'message' => 'Orders fetched successfully',
            'orders' => $orders,
        ], 200);

    }

    public function deleteOrder(Request $request) : JsonResponse {

        $validator = Validator::make($request->all(), [
            'order_id' => 'required|integer|exists:orders,id',
        ]);
        if($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $request->user();

        $order = Order::query()
        ->where('id', $request->order_id)
        ->whereBelongsTo($user)
        ->first();

        if(!$order) {
            return response()->json(['message' => 'Order not found or you are not authorized to delete it'], 404);
        }
        if($order->status !== 'pending') {
            return response()->json(['message' => 'Order is not pending'], 400);
        }

        $order->delete();

        return response()->json([
            'message' => 'Order deleted successfully',
        ], 200);
    }


    
        //! this one is the get active orders method 
        public function getActiveOrders(Request $request): JsonResponse
        {   
            $lang = $this->resolveLanguage($request);
            $user = $request->user();
        
            $activeOrders = Order::where('user_id', $user->id)
                ->whereIn('status', ['pending', 'confirmed', 'working_on_it', 'ready_for_delivery'])
                ->with(["orderItems.item:id,name_{$lang},price,image_url"])
                ->latest()
                ->get()
                ->map(fn($order) => [
                    'order_id'    => $order->id,
                    'total_price' => $order->total_price,
                    'status'      => $order->status,
                    'created_at'  => $order->created_at,
                    'items'       => $order->orderItems->map(fn($item) => [
                        'item_id'               => $item->item_id,
                        'name'                  => $item->item->{"name_{$lang}"},
                        'price'                 => $item->item_price,
                        'image_url'             => $item->item->image_url,
                        'customization_options' => $item->customization_options,
                    ]),
                ]);
        
            return response()->json([
                'message' => 'Active orders fetched successfully',
                'orders'  => $activeOrders,
            ], 200);
        }

        public function getOrderHistory(Request $request): JsonResponse  {
            $lang = $this->resolveLanguage($request);
            $user = $request->user();

            $orders = Order::where('user_id', $user->id)
                ->where('status', 'delivered')
                ->with(["orderItems.item:id,name_{$lang},price,image_url"])
                ->latest()
                ->paginate(4);

            $orders = $orders->through(fn($order) => [
                'order_id'    => $order->id,
                'total_price' => $order->total_price,
                'status'      => $order->status,
                'created_at'  => $order->created_at,
                'items'       => $order->orderItems->map(fn($item) => [
                    'item_id'               => $item->item_id,
                    'name'                  => $item->item->{"name_{$lang}"},
                    'price'                 => $item->item_price,
                    'image_url'             => $item->item->image_url,
                    'customization_options' => $item->customization_options,
                ]),
            ]);
            return response()->json($orders, 200);
        }
}

        //! this is the old code from the createOrder method
        // $order = Order::create([
        //     'user_id' => $user->id,
        //     'status' => 'pending',
        //     'total_price' => $totalPrice,
        //     'latitude' => $request->latitude,
        //     'longitude' => $request->longitude,
        //     'address' => $request->address,
        //     'created_at' => now(),
        // ]);

        
        // $cartItems = $cart->cartItems;
        
        // foreach($cartItems as $cartItem) {
        //     OrderItem::create([
        //         'order_id' => $order->id,
        //         'item_id' => $cartItem->item_id,
        //         'customization_options' => $cartItem->customization_options,
        //         'item_price' => $cartItem->item->price,
        //     ]);

            
        // }


