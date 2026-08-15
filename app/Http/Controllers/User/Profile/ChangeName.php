<?php

namespace App\Http\Controllers\User\Profile;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class ChangeName extends Controller
{
    public function changeName(Request $request) : JsonResponse {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:20',
        ]);

        if($validator->fails()) {
            return response()->json(['error' => $validator->errors()],422);
        }

        $request->user()->update(['name' => $request->name]);

        return response()->json([
            'message' => 'Name changed successfully',
        ],200);
    }
}
