<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $products = Product::with('seller')
            ->when($search, function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('nama_produk', 'ilike', "%{$keyword}%")
                        ->orWhere('judul_anime', 'ilike', "%{$keyword}%")
                        ->orWhere('jenis_merch', 'ilike', "%{$keyword}%");
                });
            })
            ->latest()
            ->paginate(9)
            ->appends($request->query());

        return view('products.index', compact('products', 'search'));
    }

    public function create()
    {
        return view('products.create');
    }

    public function store(StoreProductRequest $request)
    {
        $validated = $request->validated();

        Product::create([
            ...$validated,
            'seller_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('products.index')
            ->with('success', "Merch \"{$validated['nama_produk']}\" berhasil ditambahkan.");
    }

    public function show(string $id)
    {
        $product = Product::with('seller')->findOrFail($id);

        return view('products.show', compact('product'));
    }
}
