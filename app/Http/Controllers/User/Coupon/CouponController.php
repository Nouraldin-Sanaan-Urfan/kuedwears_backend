<?php

namespace App\Http\Controllers\User\Coupon;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;

class CouponController extends Controller
{
    //
    public function validate(Request $request) : JsonResponse
    {
        $validator = Validator::make($request->all(),[
            'code' => 'required|string',
            'subtotal' => 'required|numeric|min:0',
        ]);

        if($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        $coupon = Coupon::where('code', strtoupper($request->input('code')))->first();
        
        if(!$coupon || !$coupon->isValid((float)$request->input('subtotal'))) {
            return response()->json(['error' => 'Invalid or expired coupon'], 400);
        }

        $discount = $coupon->calculateDiscount((float)$request->input('subtotal'));

        return response()->json([
            'discount' => $discount,
            'coupon' => [
                'code' => $coupon->code,
                'discount_type' => $coupon->discount_type,
                'discount_value' => $coupon->discount_value,
            ],
        ], 200);
    }
}
