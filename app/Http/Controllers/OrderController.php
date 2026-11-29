<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $orders = Order::with(['buyer', 'orderItems.product'])
            ->when($user->role === 'pembeli', function ($query) use ($user) {
                $query->where('buyer_id', $user->id);
            })
            ->latest()
            ->paginate(10);

        return view('orders.index', compact('orders'));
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

        if ($order->status !== 'menunggu') {
            return back()->with('error', 'Pesanan ini sudah diproses sebelumnya.');
        }

        $order->update([
            'status' => 'diterima',
            'diterima_pada' => now(),
        ]);

        return back()->with('success', "Pesanan #{$order->id} berhasil diterima.");
    }
}
