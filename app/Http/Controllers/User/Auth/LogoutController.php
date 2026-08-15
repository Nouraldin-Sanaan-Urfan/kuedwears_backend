<?php

namespace App\Http\Controllers\User\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\JsonResponse;

class LogoutController extends Controller
{
    public function logout(Request $request) {
        $token = $request->user()->currentAccessToken();
        if($token) {
            $token->delete();
            return response()->json(['message' => 'Logged out successfully'], 200);
        }else{
            return response()->json(['message' => 'You are not logged in'], 401);
        }
    }
}
