@extends('layouts.app')

@section('title', 'Detail Pesanan #' . $order->id)

@section('content')
    <div class="max-w-3xl mx-auto rounded-xl bg-white p-6 sm:p-8 shadow-sm border border-slate-200">
        <a href="{{ route('orders.index') }}" class="text-sm text-indigo-700 hover:underline">&larr; Kembali ke Daftar Pesanan</a>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-2xl font-bold text-indigo-950">Detail Pesanan #{{ $order->id }}</h1>
            <span class="rounded-full px-3 py-1 text-xs font-semibold
                @if ($order->status === 'selesai') bg-indigo-100 text-indigo-800
                @elseif ($order->status === 'diterima') bg-emerald-100 text-emerald-800
                @elseif (in_array($order->status, ['ditolak', 'dibatalkan'])) bg-rose-100 text-rose-800
                @else bg-amber-100 text-amber-800 @endif">
                {{ ucfirst($order->status) }}
            </span>
        </div>

        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm bg-slate-50 p-4 rounded-lg border border-slate-200">
            <div>
                <span class="text-slate-500 block text-xs">Pembeli</span>
                <span class="font-medium">{{ $order->buyer->name ?? '-' }}</span>
            </div>
            <div>
                <span class="text-slate-500 block text-xs">Tanggal Pesan</span>
                <span class="font-medium">{{ $order->created_at->format('d/m/Y H:i') }}</span>
            </div>
            <div class="sm:col-span-2">
                <span class="text-slate-500 block text-xs">Catatan &amp; Alamat Pengiriman</span>
                <span class="font-medium">{{ $order->catatan_alamat }}</span>
            </div>
            @if ($order->diterima_pada)
                <div class="sm:col-span-2">
                    <span class="text-slate-500 block text-xs">Waktu Diterima Penjual</span>
                    <span class="font-medium text-emerald-700">
                        {{ \Carbon\Carbon::parse($order->diterima_pada)->format('d/m/Y H:i') }}
                    </span>
                </div>
            @endif
        </div>

        <div class="mt-6">
            <h2 class="text-base font-bold text-slate-900 mb-3">Item Merch</h2>
            <div class="divide-y divide-slate-100 border border-slate-200 rounded-lg">
                @foreach ($order->orderItems as $item)
                    <div class="p-4 flex items-center justify-between gap-4 text-sm">
                        <div class="flex items-center gap-3">
                            @if ($item->product?->gambar_url)
                                <img src="{{ $item->product->gambar_url }}" alt="{{ $item->product->nama_produk }}"
                                     class="w-14 h-14 object-cover rounded-lg bg-slate-100">
                            @else
                                <div class="w-14 h-14 rounded-lg bg-slate-100 flex items-center justify-center text-[10px] text-slate-400 text-center px-1">
                                    No Foto
                                </div>
                            @endif
                            <div>
                                <div class="font-semibold text-slate-900">{{ $item->product->nama_produk ?? '-' }}</div>
                                <div class="text-xs text-slate-500">
                                    Rp {{ number_format($item->harga_satuan, 0, ',', '.') }} &times; {{ $item->jumlah }}
                                </div>
                            </div>
                        </div>
                        <div class="font-bold text-indigo-950">
                            Rp {{ number_format($item->harga_satuan * $item->jumlah, 0, ',', '.') }}
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 flex items-center justify-between text-base font-bold text-indigo-950 pt-3 border-t border-slate-200">
                <span>Total Pembayaran</span>
                <span>Rp {{ number_format($order->total_harga, 0, ',', '.') }}</span>
            </div>
        </div>

        @if (auth()->user()->role === 'pembeli' && in_array($order->status, ['menunggu', 'diterima']))
            <div class="mt-6 pt-4 border-t border-slate-200 flex flex-wrap items-center gap-3">
                @if ($order->status === 'menunggu')
                    <form action="{{ route('orders.batalkan', $order->id) }}" method="POST"
                          onsubmit="return confirm('Batalkan pesanan ini dan kembalikan stok?');">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 cursor-pointer">
                            Batalkan Pesanan
                        </button>
                    </form>
                @endif

                @if ($order->status === 'diterima')
                    <form action="{{ route('orders.selesai', $order->id) }}" method="POST"
                          onsubmit="return confirm('Konfirmasi bahwa pesanan ini sudah diterima dan selesai?');">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="rounded-lg bg-indigo-900 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-800 cursor-pointer">
                            Konfirmasi Selesai
                        </button>
                    </form>
                @endif
            </div>
        @endif

        @if (auth()->user()->role === 'penjual' && $order->status === 'menunggu')
            <div class="mt-6 pt-4 border-t border-slate-200 flex flex-wrap items-center gap-3">
                <form action="{{ route('orders.terima', $order->id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 cursor-pointer">
                        Terima Pesanan
                    </button>
                </form>

                <form action="{{ route('orders.tolak', $order->id) }}" method="POST"
                      onsubmit="return confirm('Tolak pesanan ini dan kembalikan stok?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 cursor-pointer">
                        Tolak Pesanan
                    </button>
                </form>
            </div>
        @endif
    </div>
@endsection
