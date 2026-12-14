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
                    <th class="py-3 px-4">Aksi</th>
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
                                @if ($order->status === 'selesai') bg-indigo-100 text-indigo-800
                                @elseif ($order->status === 'diterima') bg-emerald-100 text-emerald-800
                                @elseif (in_array($order->status, ['ditolak', 'dibatalkan'])) bg-rose-100 text-rose-800
                                @else bg-amber-100 text-amber-800 @endif">
                                {{ ucfirst($order->status) }}
                            </span>
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('orders.show', $order->id) }}"
                                   class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                    Detail
                                </a>

                                @if (auth()->user()->role === 'pembeli' && $order->status === 'menunggu')
                                    <form action="{{ route('orders.batalkan', $order->id) }}" method="POST"
                                          onsubmit="return confirm('Batalkan pesanan ini dan kembalikan stok?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 cursor-pointer">
                                            Batalkan
                                        </button>
                                    </form>
                                @endif

                                @if (auth()->user()->role === 'pembeli' && $order->status === 'diterima')
                                    <form action="{{ route('orders.selesai', $order->id) }}" method="POST"
                                          onsubmit="return confirm('Konfirmasi bahwa pesanan ini sudah diterima dan selesai?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="rounded-lg bg-indigo-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-800 cursor-pointer">
                                            Konfirmasi Selesai
                                        </button>
                                    </form>
                                @endif

                                @if (auth()->user()->role === 'penjual' && $order->status === 'menunggu')
                                    <form action="{{ route('orders.terima', $order->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 cursor-pointer">
                                            Terima
                                        </button>
                                    </form>

                                    <form action="{{ route('orders.tolak', $order->id) }}" method="POST"
                                          onsubmit="return confirm('Tolak pesanan ini dan kembalikan stok?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 cursor-pointer">
                                            Tolak
                                        </button>
                                    </form>
                                @elseif ($order->status === 'diterima' && $order->diterima_pada)
                                    <span class="text-xs text-slate-400">
                                        Diterima {{ \Carbon\Carbon::parse($order->diterima_pada)->format('d/m/Y H:i') }}
                                    </span>
                                @elseif ($order->status === 'ditolak')
                                    <span class="text-xs text-rose-500">
                                        Ditolak
                                    </span>
                                @elseif ($order->status === 'dibatalkan')
                                    <span class="text-xs text-rose-500">
                                        Dibatalkan
                                    </span>
                                @elseif ($order->status === 'selesai')
                                    <span class="text-xs text-indigo-600">
                                        Selesai
                                    </span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->role === 'penjual' ? 7 : 6 }}" class="py-6 px-4 text-center text-slate-500">
                            Belum ada transaksi pesanan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $orders->links() }}
    </div>
@endsection
