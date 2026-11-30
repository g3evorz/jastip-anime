<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $orders = Order::with(['buyer', 'orderItems.product'])
            ->when($user->role === 'pembeli', function ($query) use ($user) {
                $query->where('buyer_id', $user->id);
            })
            ->when($user->role === 'penjual', function ($query) use ($user) {
                $query->whereHas('orderItems.product', function ($q) use ($user) {
                    $q->where('seller_id', $user->id);
                });
            })
            ->latest()
            ->paginate(10);

        return view('orders.index', compact('orders'));
    }

    public function show(Request $request, string $id)
    {
        $order = Order::with(['buyer', 'orderItems.product'])->findOrFail($id);
        Gate::authorize('view', $order);

        return view('orders.show', compact('order'));
    }

    public function store(StoreOrderRequest $request, string $productId)
    {
        $validated = $request->validated();
        $product = Product::findOrFail($productId);

        if ($product->stok < $validated['jumlah']) {
            return back()
                ->withInput()
                ->with('error', "Stok tidak mencukupi. Sisa stok: {$product->stok}.");
        }

        DB::transaction(function () use ($request, $product, $validated) {
            $subtotal = $product->harga * $validated['jumlah'];

            $order = Order::create([
                'buyer_id' => $request->user()->id,
                'total_harga' => $subtotal,
                'catatan_alamat' => $validated['catatan_alamat'],
                'status' => 'menunggu',
            ]);

            $order->orderItems()->create([
                'product_id' => $product->id,
                'jumlah' => $validated['jumlah'],
                'harga_satuan' => $product->harga,
            ]);

            $product->decrement('stok', $validated['jumlah']);
        });

        return redirect()
            ->route('orders.index')
            ->with('success', 'Pembelian berhasil dibuat dan menunggu konfirmasi penjual.');
    }

    public function terima(string $id)
    {
        $order = Order::findOrFail($id);
        Gate::authorize('process', $order);

        if ($order->status !== 'menunggu') {
            return back()->with('error', 'Pesanan ini sudah diproses sebelumnya.');
        }

        $order->update([
            'status' => 'diterima',
            'diterima_pada' => now(),
        ]);

        return back()->with('success', "Pesanan #{$order->id} berhasil diterima.");
    }

    public function tolak(string $id)
    {
        $order = Order::with('orderItems.product')->findOrFail($id);
        Gate::authorize('process', $order);

        if ($order->status !== 'menunggu') {
            return back()->with('error', 'Hanya pesanan berstatus menunggu yang bisa ditolak.');
        }

        DB::transaction(function () use ($order) {
            foreach ($order->orderItems as $item) {
                if ($item->product) {
                    $item->product->increment('stok', $item->jumlah);
                }
            }

            $order->update([
                'status' => 'ditolak',
            ]);
        });

        return back()->with('success', "Pesanan #{$order->id} ditolak dan stok produk telah dikembalikan.");
    }
}
