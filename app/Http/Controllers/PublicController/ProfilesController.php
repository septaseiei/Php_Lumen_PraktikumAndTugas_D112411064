<?php

namespace App\Http\Controllers\PublicController;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\Request;

class ProfilesController extends Controller
{
    public function show($userId)
    {
        $user = User::with('profile')->find($userId);

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        return response()->json([
            'user_id' => $user->id,
            'name'    => $user->name,
            'email'   => $user->email,
            'profile' => $user->profile,
        ], 200);
    }

    public function upsert(Request $request, $userId)
    {
        $user = User::find($userId);

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $this->validate($request, [
            'bio'     => 'nullable|string',
            'phone'   => 'nullable|string|max:30',
            'address' => 'nullable|string|max:255',
        ]);

        $profile = Profile::updateOrCreate(
            ['user_id' => $userId],
            [
                'bio'     => $request->input('bio'),
                'phone'   => $request->input('phone'),
                'address' => $request->input('address'),
            ]
        );

        $profile->load(['user' => function ($query) {
            $query->select('id', 'name', 'email');
        }]);

        return response()->json([
            'message' => 'Profile saved successfully',
            'data'    => $profile,
        ], 200);
    }
}