<?php

namespace App\Http\Controllers\User\Profile;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use App\Models\OtpAttempt;

class DeleteAccount extends Controller
{
    /**
     * Order statuses that block account deletion (anything still open or in fulfillment).
     *
     * @var list<string>
     */
    private const BLOCKING_ORDER_STATUSES = [
        'pending',
        'confirmed',
        'working_on_it',
        'ready_for_delivery',
    ];

    public function requestDeleteOtp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string|min:8',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'Invalid current password',
            ], 401);
        }

        if ($this->userHasBlockingOrders($user)) {
            return response()->json([
                'message' => 'You cannot delete your account while you have active orders. Wait until they are delivered or cancelled.',
            ], 409);
        }

        $limit = OtpAttempt::firstOrCreate(['identifier' => $user->phone]);

        if ($limit->delete_account >= 8) {
            return response()->json(['message' => 'You have reached your delete account OTP limit.'], 429);
        }

        $otp = random_int(1000, 9999);

        Cache::put($this->otpCacheKey($user), (string) $otp, now()->addMinutes(5));

        $response = Http::withToken((string) config('services.otpiq.token'))
            ->timeout(15)
            ->connectTimeout(5)
            ->post((string) config('services.otpiq.base_url'), [
                'phoneNumber' => $user->phone,
                'smsType' => 'verification',
                'provider' => 'whatsapp-sms',
                'verificationCode' => (string) $otp,
            ]);

        if ($response->failed()) {
            Cache::forget($this->otpCacheKey($user));

            return response()->json([
                'message' => 'Failed to send OTP',
            ], 500);
        }

        $limit->increment('delete_account');

        return response()->json([
            'message' => 'OTP sent to your phone',
        ], 200);
    }

    public function verifyAndDeleteAccount(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'otp' => 'required|string|size:4|regex:/^[0-9]{4}$/',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $request->user();
        $cacheKey = $this->otpCacheKey($user);
        $cachedOtp = Cache::get($cacheKey);

        $submittedOtp = $validator->validated()['otp'];

        if ($cachedOtp === null || ! hash_equals((string) $cachedOtp, $submittedOtp)) {
            return response()->json([
                'message' => 'Invalid or expired OTP',
            ], 400);
        }

        if ($this->userHasBlockingOrders($user)) {
            Cache::forget($cacheKey);

            return response()->json([
                'message' => 'You cannot delete your account while you have active orders. Wait until they are delivered or cancelled.',
            ], 409);
        }

        Cache::forget($cacheKey);

        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'message' => 'Account deleted successfully',
        ], 200);
    }

    private function otpCacheKey(User $user): string
    {
        return 'user_otp_delete_account_'.$user->id;
    }

    private function userHasBlockingOrders(User $user): bool
    {
        return $user->orders()
            ->whereIn('status', self::BLOCKING_ORDER_STATUSES)
            ->exists();
    }
}
