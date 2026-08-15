<?php

namespace App\Http\Controllers\User\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;

class ChangePasswordController extends Controller
{
    public function changePassword(Request $request) {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string|min:8',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        if($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        $user = $request->user();
        if(!Hash::check($request->current_password, $user->password)) {
            return response()->json(['error' => 'Invalid current password'], 401);
        }

        // $user->update(['password' => $request->new_password]);
        $user->password = $request->new_password;
        $user->save();
        $user->tokens()->delete();
        

        return response()->json([
            'message' => 'Password changed successfully',
        ],200);
    }
}
