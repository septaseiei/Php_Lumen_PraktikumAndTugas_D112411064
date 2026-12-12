<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class PostsController extends Controller
{
    public function index(Request $request)
    {
        if (Gate::denies('read-post')) {
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'You are unauthorized'
            ], 403);
        }

        if (Auth::user()->role === 'admin') {
            // kalau admin, akan query semua posts record
            $posts = Post::OrderBy("id", "DESC")->paginate(2)->toArray();
        } else {
            // kalau bukan admin, hanya akan query post sesuai dengan user id yang login
            $posts = Post::Where(['user_id' => Auth::user()->id])->OrderBy("id", "DESC")->paginate(2)->toArray();
        }

        $response = [
            "total_count" => $posts["total"],
            "limit" => $posts["per_page"],
            "pagination" => [
                "next_page" => $posts["next_page_url"],
                "current_page" => $posts["current_page"]
            ],
            "data" => $posts["data"],
        ];

        return response()->json($response, 200);
    }

    public function store(Request $request)
    {
        if (Gate::denies('create-post')) {
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'You are unauthorized'
            ], 403);
        }

        $input = $request->except('image');
        $validationRules = [
            'title'   => 'required|min:5',
            'content' => 'required|min:10',
            'status'  => 'required|in:draft,published',
            'image'   => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];

        // Jika admin mengirim user_id valid, pakai itu; jika editor, paksa pakai ID user yang login
        if (Auth::user()->role === 'admin' && $request->filled('user_id')) {
            $validationRules['user_id'] = 'required|exists:users,id';
        } else {
            $input['user_id'] = Auth::user()->id;
        }

        $validator = Validator::make($request->all(), $validationRules);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        // Proses upload file gambar jika ada
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $nameOnly = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $cleanName = str_replace(' ', '_', $nameOnly);

            $imageName = $input['user_id'] . '_' . time() . '_' . $cleanName;
            $file->move(storage_path('uploads/image_post'), $imageName);
            $input['image'] = $imageName;
        }

        $post = Post::create($input);
        return response()->json($post, 201);
    }

    public function show(Request $request, $id)
    {
        $acceptHeader = $request->header('Accept');

        if ($acceptHeader !== 'application/json' && $acceptHeader !== 'application/xml') {
            return response('Not Acceptable!', 406);
        }

        $post = Post::find($id);

        if (!$post) {
            if ($acceptHeader === 'application/xml') {
                $xml = new \SimpleXMLElement('<response/>');
                $xml->addChild('message', 'Post not found');
                return response($xml->asXML(), 404)->header('Content-Type', 'application/xml');
            }
            return response()->json(['message' => 'Post not found'], 404);
        }

        if (Gate::denies('view-post', $post)) {
            if ($acceptHeader === 'application/xml') {
                $xml = new \SimpleXMLElement('<response/>');
                $xml->addChild('success', 'false');
                $xml->addChild('status', '403');
                $xml->addChild('message', 'You are unauthorized');
                return response($xml->asXML(), 403)->header('Content-Type', 'application/xml');
            }
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'You are unauthorized'
            ], 403);
        }

        if ($acceptHeader === 'application/xml') {
            $xml = new \SimpleXMLElement('<post/>');
            $xml->addChild('id', htmlspecialchars((string) $post->id, ENT_XML1, 'UTF-8'));
            $xml->addChild('title', htmlspecialchars((string) $post->title, ENT_XML1, 'UTF-8'));
            $xml->addChild('status', htmlspecialchars((string) $post->status, ENT_XML1, 'UTF-8'));
            $xml->addChild('content', htmlspecialchars((string) $post->content, ENT_XML1, 'UTF-8'));
            $xml->addChild('image', htmlspecialchars((string) ($post->image ?? ''), ENT_XML1, 'UTF-8'));
            $xml->addChild('user_id', htmlspecialchars((string) $post->user_id, ENT_XML1, 'UTF-8'));
            $xml->addChild('created_at', htmlspecialchars((string) $post->created_at, ENT_XML1, 'UTF-8'));
            $xml->addChild('updated_at', htmlspecialchars((string) $post->updated_at, ENT_XML1, 'UTF-8'));

            return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
        }

        return response()->json($post, 200);
    }

    public function update(Request $request, int $id)
    {
        $input = $request->except('image');

        // Cek apakah data post berdasarkan ID tersedia
        $post = Post::find($id);

        if (!$post) {
            abort(404);
        }

        if (Gate::denies('update-post', $post)) {
            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => 'You are unauthorized'
            ], 403);
        }

        // Validation Rules
        $validationRules = [
            'title'   => 'required|min:5',
            'content' => 'required|min:10',
            'status'  => 'required|in:draft,published',
            'image'   => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];

        $validator = Validator::make($request->all(), $validationRules);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }
        // Validation End

        // Jika upload gambar baru saat update, hapus gambar lama
        if ($request->hasFile('image')) {
            if ($post->image) {
                $oldImagePath = storage_path('uploads/image_post') . '/' . $post->image;
                if (file_exists($oldImagePath)) {
                    unlink($oldImagePath);
                }
            }

            $file = $request->file('image');
            $nameOnly = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $cleanName = str_replace(' ', '_', $nameOnly);

            $imageName = $post->user_id . '_' . time() . '_' . $cleanName;
            $file->move(storage_path('uploads/image_post'), $imageName);
            $input['image'] = $imageName;
        }

        $post->fill($input);
        $post->save();

        return response()->json($post, 200);
    }

    public function destroy(Request $request, $id)
    {
        $acceptHeader = $request->header('Accept');

        if ($acceptHeader !== 'application/json' && $acceptHeader !== 'application/xml') {
            return response('Not Acceptable!', 406);
        }

        $post = Post::find($id);

        if (!$post) {
            $message = 'Post not found';

            if ($acceptHeader === 'application/xml') {
                $xml = new \SimpleXMLElement('<response/>');
                $xml->addChild('message', htmlspecialchars($message, ENT_XML1, 'UTF-8'));
                return response($xml->asXML(), 404)->header('Content-Type', 'application/xml');
            }

            return response()->json(['message' => $message], 404);
        }

        if (Gate::denies('delete-post', $post)) {
            $message = 'You are unauthorized';

            if ($acceptHeader === 'application/xml') {
                $xml = new \SimpleXMLElement('<response/>');
                $xml->addChild('success', 'false');
                $xml->addChild('status', '403');
                $xml->addChild('message', htmlspecialchars($message, ENT_XML1, 'UTF-8'));
                return response($xml->asXML(), 403)->header('Content-Type', 'application/xml');
            }

            return response()->json([
                'success' => false,
                'status' => 403,
                'message' => $message
            ], 403);
        }

        // Hapus file gambar dari storage jika post dihapus
        if ($post->image) {
            $imagePath = storage_path('uploads/image_post') . '/' . $post->image;
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }

        $post->delete();
        $message = "Post with id $id has been deleted successfully.";

        if ($acceptHeader === 'application/xml') {
            $xml = new \SimpleXMLElement('<response/>');
            $xml->addChild('message', htmlspecialchars($message, ENT_XML1, 'UTF-8'));
            return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
        }

        return response()->json(['message' => $message], 200);
    }

    /**
     * Menampilkan file gambar post (GET /post/image/{imageName})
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