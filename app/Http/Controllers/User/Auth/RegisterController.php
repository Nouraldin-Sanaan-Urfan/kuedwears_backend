<?php

namespace App\Http\Controllers\User\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use App\Models\User;
use App\Models\OtpAttempt;

class RegisterController extends Controller
{
    public function register(Request $request) {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:50',
            'phone' => 'required|string|min:13|max:15',
            'password' => 'required|string|min:6',
        ]);

        

        if($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }
        $user = User::where('phone', $request->phone)->first();
        if($user) {
            return response()->json(['error' => 'User already exists'], 400);
        } else {
            $limit = OtpAttempt::firstOrCreate(['identifier' => $request->phone]);

            if($limit->register >= 18){
                return response()->json(['error' => 'You have reached the maximum number of attempts'], 429);
            }

            $otp = random_int(1000,9999);

            Cache::put('otp_register_' . $request->phone, [
                'name' => $request->name,
                'password' => $request->password,
                'otp' => $otp,
            ],now()->addMinutes(5));

            $response = Http::withToken(config('services.otpiq.token'))->post(config('services.otpiq.base_url'), [
                "phoneNumber" => $request->phone,
                "smsType" => "verification",
                "provider" => "whatsapp-sms",
                "verificationCode" => (string) $otp,
            ]);

            if($response->failed()) {
                return response()->json(['error' => 'Failed to send OTP'],500);
            }
            $limit->increment('register');
            return response()->json([
                'message' => 'OTP sent to your phone',
            ],200);
        }
    }

    public function verifyOtp(Request $request) {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string|min:13|max:15',
            'otp' => 'required|string|min:4|max:4',
        ]);

        if($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        $cacheData = Cache::get('otp_register_' . $request->phone);

        if(!$cacheData) {
            return response()->json(['error' => 'Invalid OTP'], 400);
        }

        if($cacheData['otp'] != $request->otp) {
            return response()->json(['error' => 'Invalid OTP'], 400);
        }
        
        $user = User::create([
            'name' => $cacheData['name'],
            'phone' => $request->phone,
            'password' => $cacheData['password'],
            'phone_verified_at' => now()
        ]);
        Cache::forget('otp_register_' . $request->phone);

        return response()->json([
            'message' => 'User registered successfully',
        ],200);
    }
}
