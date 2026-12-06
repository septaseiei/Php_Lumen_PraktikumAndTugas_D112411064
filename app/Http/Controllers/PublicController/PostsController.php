<?php

namespace App\Http\Controllers\PublicController;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;

class PostsController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $posts = Post::with(['user' => function ($query) {
            $query->select('id', 'name');
        }])->orderBy('id', 'DESC')->paginate(10);

        return response()->json($posts, 200);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $post = Post::with(['user' => function ($query) {
            $query->select('id', 'name');
        }])->find($id);

        if (!$post) {
            abort(404);
        }

        return response()->json($post, 200);
    }
}