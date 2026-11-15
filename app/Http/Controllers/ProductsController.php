<?php
namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    // Menampilkan daftar produk milik user yang sedang login
    public function index()
    {
        $products = Product::where('user_id', Auth::user()->id)->get();
        return response()->json($products, 200);
    }

    // Menyimpan produk baru
    public function store(Request $request)
    {
        $this->validate($request, [
            'name' => 'required|string',
            'description' => 'required|string',
            'price' => 'required|numeric',
        ]);

        $product = Product::create([
            'user_id' => Auth::user()->id,
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'price' => $request->input('price'),
        ]);

        return response()->json($product, 201);
    }

    // Menampilkan detail produk berdasarkan ID
    public function show($id)
    {
        $product = Product::where('user_id', Auth::user()->id)->where('id', $id)->first();

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        return response()->json($product, 200);
    }

    // Memperbarui produk
    public function update(Request $request, $id)
    {
        $product = Product::where('user_id', Auth::user()->id)->where('id', $id)->first();

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        $product->update($request->all());

        return response()->json($product, 200);
    }

    // Menghapus produk
    public function destroy($id)
    {
        $product = Product::where('user_id', Auth::user()->id)->where('id', $id)->first();

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        $product->delete();

        return response()->json(['message' => 'Product deleted successfully'], 200);
    }
}