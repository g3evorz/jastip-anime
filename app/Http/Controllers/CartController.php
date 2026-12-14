<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $cart = $request->session()->get('cart', []);
        $productIds = array_keys($cart);

        $products = Product::with('seller')
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $items = [];
        $totalHarga = 0;

        foreach ($cart as $productId => $qty) {
            $product = $products->get((int) $productId);
            if (! $product) {
                continue;
            }

            $validQty = min((int) $qty, max(0, (int) $product->stok));
            $subtotal = $product->harga * $validQty;
            $totalHarga += $subtotal;

            $items[] = [
                'product' => $product,
                'jumlah' => $validQty,
                'subtotal' => $subtotal,
            ];
        }

        return view('cart.index', compact('items', 'totalHarga'));
    }

    public function add(Request $request, string $productId)
    {
        $validated = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
        ], [
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.integer' => 'Jumlah harus berupa angka.',
            'jumlah.min' => 'Minimal 1 item.',
        ]);

        $product = Product::findOrFail($productId);

        if ($product->stok < 1) {
            return back()->with('error', 'Stok merch sedang habis.');
        }

        $cart = $request->session()->get('cart', []);
        $currentQty = (int) ($cart[$product->id] ?? 0);
        $newQty = $currentQty + (int) $validated['jumlah'];

        if ($newQty > $product->stok) {
            return back()
                ->withInput()
                ->with('error', "Total jumlah di keranjang ({$newQty}) melebihi stok tersedia ({$product->stok}).");
        }

        $cart[$product->id] = $newQty;
        $request->session()->put('cart', $cart);

        return redirect()
            ->route('cart.index')
            ->with('success', "\"{$product->nama_produk}\" ditambahkan ke keranjang.");
    }

    public function update(Request $request, string $productId)
    {
        $validated = $request->validate([
            'jumlah' => ['required', 'integer', 'min:0'],
        ]);

        $product = Product::findOrFail($productId);
        $cart = $request->session()->get('cart', []);
        $qty = (int) $validated['jumlah'];

        if ($qty === 0) {
            unset($cart[$product->id]);
            $request->session()->put('cart', $cart);

            return back()->with('success', 'Item dihapus dari keranjang.');
        }

        if ($qty > $product->stok) {
            return back()->with('error', "Jumlah melebihi stok {$product->nama_produk} (tersedia: {$product->stok}).");
        }

        $cart[$product->id] = $qty;
        $request->session()->put('cart', $cart);

        return back()->with('success', 'Jumlah item di keranjang diperbarui.');
    }

    public function remove(Request $request, string $productId)
    {
        $cart = $request->session()->get('cart', []);
        unset($cart[(int) $productId]);
        $request->session()->put('cart', $cart);

        return back()->with('success', 'Item dihapus dari keranjang.');
    }

    public function checkout(Request $request)
    {
        $validated = $request->validate([
            'catatan_alamat' => ['required', 'string', 'max:500'],
        ], [
            'catatan_alamat.required' => 'Catatan/alamat pengiriman wajib diisi.',
        ]);

        $cart = $request->session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('cart.index')->with('error', 'Keranjang belanja masih kosong.');
        }

        $checkoutError = DB::transaction(function () use ($request, $cart, $validated): ?string {
            $productIds = array_keys($cart);
            $products = Product::whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($cart as $productId => $qty) {
                $product = $products->get((int) $productId);
                $jumlah = (int) $qty;

                if (! $product || $jumlah < 1) {
                    return 'Ada item tidak valid di keranjang.';
                }

                if ($product->stok < $jumlah) {
                    return "Stok \"{$product->nama_produk}\" tidak cukup (tersisa {$product->stok}).";
                }
            }

            // Kelompokkan item berdasarkan seller_id agar pesanan per penjual tetap terisolasi
            $itemsBySeller = [];
            foreach ($cart as $productId => $qty) {
                $product = $products->get((int) $productId);
                $itemsBySeller[$product->seller_id][] = [
                    'product' => $product,
                    'jumlah' => (int) $qty,
                ];
            }

            foreach ($itemsBySeller as $sellerItems) {
                $totalOrder = 0;
                foreach ($sellerItems as $entry) {
                    $totalOrder += $entry['product']->harga * $entry['jumlah'];
                }

                $order = Order::create([
                    'buyer_id' => $request->user()->id,
                    'total_harga' => $totalOrder,
                    'catatan_alamat' => $validated['catatan_alamat'],
                    'status' => 'menunggu',
                ]);

                foreach ($sellerItems as $entry) {
                    /** @var Product $product */
                    $product = $entry['product'];
                    $jumlah = $entry['jumlah'];

                    $order->orderItems()->create([
                        'product_id' => $product->id,
                        'jumlah' => $jumlah,
                        'harga_satuan' => $product->harga,
                    ]);

                    $product->decrement('stok', $jumlah);
                }
            }

            return null;
        });

        if ($checkoutError) {
            return redirect()
                ->route('cart.index')
                ->with('error', $checkoutError);
        }

        $request->session()->forget('cart');

        return redirect()
            ->route('orders.index')
            ->with('success', 'Checkout berhasil! Pesanan telah diteruskan ke penjual terkait.');
    }
}
