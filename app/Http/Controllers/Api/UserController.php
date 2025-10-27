<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{

    public function dashboard(Request $request)
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Welcome to user dashboard',
            'user' =>  $request->user()
        ]);
    }

    public function profile(Request $request)
    {
        return response()->json([
            'status' => 'success',
            'user' => $request->user()
        ]);
    }

    // public function updateProfile(Request $request)
    // {
    //     // $user = Auth::user();
    //     $user = $request->user();

    //     $request->validate([
    //         'name' => 'required|string|max:255',
    //         'email' => 'required|email|unique:users,email,' . $user->id,
    //     ]);

    //     $user->update($request->only('name', 'email'));

    //     return response()->json([
    //         'status' => 'success',
    //         'message' => 'Profile updated successfully',
    //         'user' => $user
    //     ]);
    // }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        // Update basic profile info
        $user->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        // Handle profile photo upload
        if ($request->hasFile('profile_photo')) {
            // Delete old photo if exists
            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            // Store new photo
            $path = $request->file('profile_photo')->store('profile-photos', 'public');

            $user->update([
                'profile_photo_path' => $path
            ]);
        }

        // Refresh user
        $user->refresh();

        return response()->json([
            'status' => 'success',
            'message' => 'Profile updated successfully',
            'user' => $user
        ]);
    }
}
