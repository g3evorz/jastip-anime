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

    public function show(Request $request, string $id)
    {
        $user = $request->user();
        $order = Order::with(['buyer', 'orderItems.product'])->findOrFail($id);

        if ($user->role === 'pembeli' && $order->buyer_id !== $user->id) {
            abort(403, 'Anda tidak berhak melihat pesanan ini.');
        }

        return view('orders.show', compact('order'));
    }

    public function store(StoreOrderRequest $request, string $productId)
    {
        $validated = $request->validated();

        $insufficientStockMessage = DB::transaction(function () use ($request, $productId, $validated): ?string {
            $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();

            if ($product->stok < $validated['jumlah']) {
                return "Stok tidak mencukupi. Sisa stok: {$product->stok}.";
            }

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

            return null;
        });

        if ($insufficientStockMessage !== null) {
            return back()
                ->withInput()
                ->with('error', $insufficientStockMessage);
        }

        return redirect()
            ->route('orders.index')
            ->with('success', 'Pembelian berhasil dibuat dan menunggu konfirmasi penjual.');
    }

    public function terima(string $id)
    {
        $updated = DB::transaction(function () use ($id): ?Order {
            $order = Order::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($order->status !== 'menunggu') {
                return null;
            }

            $order->update([
                'status' => 'diterima',
                'diterima_pada' => now(),
            ]);

            return $order;
        });

        if (! $updated) {
            return back()->with('error', 'Pesanan ini sudah diproses sebelumnya.');
        }

        return back()->with('success', "Pesanan #{$updated->id} berhasil diterima.");
    }

    public function tolak(string $id)
    {
        $rejected = DB::transaction(function () use ($id): ?Order {
            $order = Order::whereKey($id)
                ->lockForUpdate()
                ->with('orderItems.product')
                ->firstOrFail();

            if ($order->status !== 'menunggu') {
                return null;
            }

            foreach ($order->orderItems as $item) {
                if ($item->product) {
                    $item->product->increment('stok', $item->jumlah);
                }
            }

            $order->update([
                'status' => 'ditolak',
            ]);

            return $order;
        });

        if (! $rejected) {
            return back()->with('error', 'Hanya pesanan berstatus menunggu yang bisa ditolak.');
        }

        return back()->with('success', "Pesanan #{$rejected->id} ditolak dan stok produk telah dikembalikan.");
    }
}
