<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfilesController extends Controller
{
    /**
     * Membuat atau memperbarui profil user (POST /profiles)
     */
    public function store(Request $request)
    {
        $this->validate($request, [
            'title'   => 'required|min:5',
            'status'  => 'required|in:draft,published',
            'content' => 'required|min:10',
            'image'   => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $data = [
            'title'   => $request->input('title'),
            'status'  => $request->input('status'),
            'content' => $request->input('content'),
            'user_id' => Auth::user()->id,
        ];

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $nameOnly = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $cleanName = str_replace(' ', '_', $nameOnly);

            $imageName = Auth::user()->id . '_' . time() . '_' . $cleanName;
            $file->move(storage_path('uploads/image_post'), $imageName);
            $data['image'] = $imageName;
        }

        $post = Post::create($data);

        return response()->json($post, 200);
    }

    /**
     * Menampilkan profil berdasarkan user_id (GET /profile/{userId})
     */
    public function show($userId)
    {
        $profile = Profile::where('user_id', $userId)->first();

        if (!$profile) {
            return response()->json(['message' => 'Profile not found!'], 404);
        }

        return response()->json($profile, 200);
    }

    /**
     * Menampilkan file gambar profil (GET /profile/image/{imageName})
     */
    public function image($imageName)
    {
        $decodedName = urldecode($imageName);
        $imagePath = storage_path('uploads/image_post') . '/' . $decodedName;

        if (file_exists($imagePath)) {
            $file = file_get_contents($imagePath);
            $mimeType = mime_content_type($imagePath);

            return response($file, 200)->header('Content-Type', $mimeType);
        }

        return response()->json(['message' => 'Image not found!'], 404);
    }
}