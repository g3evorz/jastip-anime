@extends('layouts.app')

@section('title', auth()->user()->role === 'penjual' ? 'Pesanan Masuk' : 'Pesanan Saya')

@section('content')
    <h1 class="text-2xl font-bold text-indigo-950 mb-6">
        {{ auth()->user()->role === 'penjual' ? 'Daftar Pesanan Masuk' : 'Riwayat Pesanan Saya' }}
    </h1>

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm border border-slate-200">
        <table class="w-full text-left border-collapse text-sm">
            <thead class="bg-slate-100 text-slate-700 border-b border-slate-200">
                <tr>
                    <th class="py-3 px-4">ID</th>
                    @if (auth()->user()->role === 'penjual')
                        <th class="py-3 px-4">Pembeli</th>
                    @endif
                    <th class="py-3 px-4">Item Merch</th>
                    <th class="py-3 px-4">Total</th>
                    <th class="py-3 px-4">Alamat / Catatan</th>
                    <th class="py-3 px-4">Status</th>
                    @if (auth()->user()->role === 'penjual')
                        <th class="py-3 px-4">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($orders as $order)
                    <tr>
                        <td class="py-3 px-4 font-medium">#{{ $order->id }}</td>
                        @if (auth()->user()->role === 'penjual')
                            <td class="py-3 px-4">{{ $order->buyer->name ?? '-' }}</td>
                        @endif
                        <td class="py-3 px-4">
                            @foreach ($order->orderItems as $item)
                                <div>{{ $item->product->nama_produk ?? '-' }} (x{{ $item->jumlah }})</div>
                            @endforeach
                        </td>
                        <td class="py-3 px-4 font-semibold">
                            Rp {{ number_format($order->total_harga, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 text-slate-600">{{ $order->catatan_alamat }}</td>
                        <td class="py-3 px-4">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold
                                @if ($order->status === 'diterima') bg-emerald-100 text-emerald-800
                                @elseif ($order->status === 'ditolak') bg-rose-100 text-rose-800
                                @else bg-amber-100 text-amber-800 @endif">
                                {{ ucfirst($order->status) }}
                            </span>
                        </td>
                        @if (auth()->user()->role === 'penjual')
                            <td class="py-3 px-4">
                                @if ($order->status === 'menunggu')
                                    <form action="{{ route('orders.terima', $order->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 cursor-pointer">
                                            Terima Pembelian
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">
                                        Diterima {{ $order->diterima_pada ? \Carbon\Carbon::parse($order->diterima_pada)->format('d/m/Y H:i') : '' }}
                                    </span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-6 px-4 text-center text-slate-500">Belum ada transaksi pesanan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $orders->links() }}
    </div>
@endsection
