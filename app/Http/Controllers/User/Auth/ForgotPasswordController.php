<?php

namespace App\Http\Controllers\User\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use App\Models\OtpAttempt;

class ForgotPasswordController extends Controller
{
    //! first step to verify the phone number and send the otp,
    public function sendOtp(Request $request) {
        $validator = Validator::make($request->all() , [
            'phone' => 'required|string|min:13|max:15',
        ]);

        if($validator->fails()){
            return response()->json(['error' => $validator->errors()], 422);
        }

        $user =User::where('phone' , $request->phone)->first();

        if(!$user) {
            return response()->json(['error' => 'User not found'],404);
        } else {

            $otp = random_int(1000,9999);

            Cache::put('otp_forgot_' . $request->phone, [
                'otp' => $otp,
            ], now()->addMinutes(5));

            $response = Http::withToken(
                config('services.otpiq.token')
            )->post(
                config('services.otpiq.base_url'),
                [
                    "phoneNumber" => $request->phone,
                    "smsType" => "verification",
                    "provider" => "whatsapp-sms",
                    "verificationCode" => (string) $otp,
                ]
            );

            if($response->failed()) {
                return response()->json(['error' => 'Failed to send OTP'],500);
            }
            
            $limit = OtpAttempt::firstOrCreate(['identifier' => $request->phone]);

            if($limit->forgot_password >= 12){
                return response()->json(['error' => 'You have reached the maximum number of attempts'], 429);
            }

            $limit->increment('forgot_password');
            
            return response()->json([
                'message' => 'OTP sent to your phone',
            ],200);
        }
    }

    //! second step to verify the otp and reset the password,
    public function verifyOtp(Request $request) {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string|min:13|max:15',
            'otp' => 'required|string|min:4|max:4',
        ]);

        if($validator->fails()){
            return response()->json(['error' => $validator->errors()],422);
        }

        $cacheData = Cache::get('otp_forgot_' . $request->phone);

        if(!$cacheData){
            return response()->json(['error' => 'Otp expired'],400);
        } elseif($cacheData['otp'] != $request->otp) {
            return response()->json(['error' => 'Invalid otp'],400);
        } else {

            $token = Str::random(60);
            Cache::put('password_reset_token_' . $request->phone, $token, now()->addMinutes(10));
            Cache::forget('otp_forgot_' . $request->phone);
            
            return response()->json([
                'message' => 'OTP verified successfully',
                'token' => $token,
                'phone' => $request->phone,
            ],200);
        }
    }
    //! third step to reset the password,
    public function resetPassword(Request $request) {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string|min:13|max:15',
            'password' => 'required|string|min:8|max:32|confirmed',
            'token' => 'required|string|min:60|max:60',
        ]);

        if($validator->fails()) {
            return response()->json(['error' => $validator->errors()],422);
        }
        $token = Cache::get('password_reset_token_' . $request->phone);

        if(!$token) {
            return response()->json(['error' => 'expired token'],400);
        } elseif($token != $request->token) {
            return response()->json(['error' => 'invalid token'],400);
        } else{
            $user = User::where('phone' , $request->phone)->first();
            if(!$user) {
                return response()->json(['error' => 'User not found'],404);
            }

            $user->password = $request->password;
            $user->save();
            Cache::forget('password_reset_token_' . $request->phone);

            $user->tokens()->delete();

            return response()->json([
                'message' => 'Password reset successfully',
            ],200);
        }
    }
}
