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

        $stockError = DB::transaction(function () use ($request, $productId, $validated): ?string {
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

        if ($stockError) {
            return back()
                ->withInput()
                ->with('error', $stockError);
        }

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

        if (! $this->restoreStockAndUpdateStatus($order, 'ditolak')) {
            return back()->with('error', 'Hanya pesanan berstatus menunggu yang bisa ditolak.');
        }

        return back()->with('success', "Pesanan #{$order->id} ditolak dan stok produk telah dikembalikan.");
    }

    public function batalkan(string $id)
    {
        $order = Order::with('orderItems.product')->findOrFail($id);
        Gate::authorize('cancel', $order);

        if (! $this->restoreStockAndUpdateStatus($order, 'dibatalkan')) {
            return back()->with('error', 'Hanya pesanan berstatus menunggu yang bisa dibatalkan.');
        }

        return back()->with('success', "Pesanan #{$order->id} berhasil dibatalkan dan stok produk telah dikembalikan.");
    }

    public function selesai(string $id)
    {
        $order = Order::findOrFail($id);
        Gate::authorize('complete', $order);

        if ($order->status !== 'diterima') {
            return back()->with('error', 'Pesanan hanya bisa dikonfirmasi selesai setelah diterima penjual.');
        }

        $order->update([
            'status' => 'selesai',
        ]);

        return back()->with('success', "Pesanan #{$order->id} telah dikonfirmasi selesai. Terima kasih!");
    }

    private function restoreStockAndUpdateStatus(Order $order, string $status): bool
    {
        return DB::transaction(function () use ($order, $status): bool {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== 'menunggu') {
                return false;
            }

            $lockedOrder->load('orderItems.product');

            foreach ($lockedOrder->orderItems as $item) {
                if ($item->product) {
                    $item->product->increment('stok', $item->jumlah);
                }
            }

            return $lockedOrder->update([
                'status' => $status,
            ]);
        });
    }
}
