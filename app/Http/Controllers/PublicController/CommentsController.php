<?php

namespace App\Http\Controllers\PublicController;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;

class CommentsController extends Controller
{
    /**
     * Get all comments for a specific post (including user object)
     */
    public function indexByPost($postId)
    {
        $post = Post::find($postId);

        if (!$post) {
            return response()->json(['message' => 'Post not found'], 404);
        }

        $comments = Comment::with(['user' => function ($query) {
            $query->select('id', 'name');
        }])
            ->where('post_id', $postId)
            ->orderBy('id', 'DESC')
            ->get();

        return response()->json([
            'post_id' => (int) $postId,
            'comments' => $comments,
        ], 200);
    }

    /**
     * Create a new comment on a specific post
     */
    public function store(Request $request, $postId)
    {
        $post = Post::find($postId);

        if (!$post) {
            return response()->json(['message' => 'Post not found'], 404);
        }

        $this->validate($request, [
            'user_id' => 'required|integer|exists:users,id',
            'body'    => 'required|string',
        ]);

        $comment = Comment::create([
            'user_id' => $request->input('user_id'),
            'post_id' => $postId,
            'body'    => $request->input('body'),
        ]);

        $comment->load(['user' => function ($query) {
            $query->select('id', 'name');
        }]);

        return response()->json([
            'message' => 'Comment created successfully',
            'data'    => $comment,
        ], 201);
    }
}