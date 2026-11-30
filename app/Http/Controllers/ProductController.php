<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $jenis = $request->query('jenis');
        $sort = $request->query('sort') ?: 'latest';

        $jenisList = Product::select('jenis_merch')
            ->distinct()
            ->orderBy('jenis_merch')
            ->pluck('jenis_merch');

        $products = Product::with('seller')
            ->when($search, function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->whereLike('nama_produk', "%{$keyword}%")
                        ->orWhereLike('judul_anime', "%{$keyword}%")
                        ->orWhereLike('jenis_merch', "%{$keyword}%");
                });
            })
            ->when($jenis, function ($query, $jenisMerch) {
                $query->where('jenis_merch', $jenisMerch);
            });

        match ($sort) {
            'price_asc' => $products->orderBy('harga', 'asc'),
            'price_desc' => $products->orderBy('harga', 'desc'),
            'stock_desc' => $products->orderBy('stok', 'desc'),
            default => $products->latest(),
        };

        $products = $products
            ->paginate(9)
            ->appends($request->query());

        return view('products.index', compact('products', 'search', 'jenis', 'jenisList', 'sort'));
    }

    public function create()
    {
        return view('products.create');
    }

    public function store(StoreProductRequest $request)
    {
        $validated = $request->validated();

        if ($request->hasFile('gambar')) {
            $validated['gambar'] = $request->file('gambar')->store('products', 'public');
        }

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

    public function edit(string $id)
    {
        $product = Product::findOrFail($id);
        Gate::authorize('update', $product);

        return view('products.edit', compact('product'));
    }

    public function update(UpdateProductRequest $request, string $id)
    {
        $product = Product::findOrFail($id);
        Gate::authorize('update', $product);

        $validated = $request->validated();

        if ($request->hasFile('gambar')) {
            if ($product->gambar && Storage::disk('public')->exists($product->gambar)) {
                Storage::disk('public')->delete($product->gambar);
            }
            $validated['gambar'] = $request->file('gambar')->store('products', 'public');
        }

        $product->update($validated);

        return redirect()
            ->route('products.show', $product->id)
            ->with('success', "Merch \"{$product->nama_produk}\" berhasil diperbarui.");
    }

    public function destroy(string $id)
    {
        $product = Product::withCount('orderItems')->findOrFail($id);
        Gate::authorize('delete', $product);

        if ($product->order_items_count > 0) {
            return back()->with('error', 'Produk tidak bisa dihapus karena sudah tercatat pada riwayat pesanan.');
        }

        if ($product->gambar && Storage::disk('public')->exists($product->gambar)) {
            Storage::disk('public')->delete($product->gambar);
        }

        $nama = $product->nama_produk;
        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('success', "Merch \"{$nama}\" berhasil dihapus.");
    }
}
