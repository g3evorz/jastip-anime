@extends('layouts.app')

@section('title', 'Keranjang Belanja Merch')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-indigo-950">Keranjang Belanja</h1>
            <p class="text-sm text-slate-600">Jika ada merch dari penjual berbeda, sistem otomatis memisahkannya menjadi pesanan per penjual.</p>
        </div>
        <a href="{{ route('products.index') }}" class="text-sm font-medium text-indigo-700 hover:underline">
            &larr; Lanjut Belanja Merch
        </a>
    </div>

    @if (empty($items))
        <div class="rounded-xl bg-white p-8 text-center shadow-sm border border-slate-200">
            <p class="text-sm text-slate-500 mb-4">Keranjang belanja kamu masih kosong.</p>
            <a href="{{ route('products.index') }}"
               class="inline-block rounded-lg bg-indigo-900 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800">
                Jelajahi Katalog Merch
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-4">
                @foreach ($items as $entry)
                    @php
                        $product = $entry['product'];
                        $jumlah = $entry['jumlah'];
                        $subtotal = $entry['subtotal'];
                    @endphp
                    <div class="rounded-xl bg-white p-4 sm:p-5 shadow-sm border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            @if ($product->gambar_url)
                                <img src="{{ $product->gambar_url }}" alt="{{ $product->nama_produk }}"
                                     class="w-16 h-16 object-cover rounded-lg bg-slate-100 shrink-0">
                            @endif
                            <div>
                                <div class="text-xs text-slate-500">
                                    {{ $product->judul_anime }} &bull; Penjual: {{ $product->seller->name ?? '-' }}
                                </div>
                                <h2 class="font-bold text-slate-900">{{ $product->nama_produk }}</h2>
                                <div class="text-sm font-semibold text-indigo-950 mt-0.5">
                                    Rp {{ number_format($product->harga, 0, ',', '.') }}
                                    <span class="text-xs font-normal text-slate-500">(Stok: {{ $product->stok }})</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <form action="{{ route('cart.update', $product->id) }}" method="POST" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="number" name="jumlah" value="{{ $jumlah }}" min="0" max="{{ $product->stok }}"
                                       class="w-20 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                                <button type="submit"
                                        class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 cursor-pointer">
                                    Update
                                </button>
                            </form>

                            <form action="{{ route('cart.remove', $product->id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                    Hapus
                                </button>
                            </form>

                            <div class="text-right min-w-24 font-bold text-slate-900 text-sm">
                                Rp {{ number_format($subtotal, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="rounded-xl bg-white p-6 shadow-sm border border-slate-200 h-fit">
                <h2 class="text-lg font-bold text-indigo-950 mb-4">Ringkasan Checkout</h2>

                <div class="flex items-center justify-between text-base font-bold text-slate-900 pb-4 border-b border-slate-200">
                    <span>Total Keseluruhan</span>
                    <span>Rp {{ number_format($totalHarga, 0, ',', '.') }}</span>
                </div>

                <form action="{{ route('cart.checkout') }}" method="POST" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <label for="catatan_alamat" class="block text-sm font-medium mb-1">Catatan &amp; Alamat Pengiriman</label>
                        <textarea name="catatan_alamat" id="catatan_alamat" rows="3"
                                  placeholder="Tulis alamat lengkap dan catatan pengiriman..."
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">{{ old('catatan_alamat') }}</textarea>
                        @error('catatan_alamat')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                            class="w-full rounded-lg bg-amber-400 py-2.5 text-sm font-semibold text-slate-950 hover:bg-amber-300 cursor-pointer">
                        Checkout Semua Item
                    </button>
                </form>
            </div>
        </div>
    @endif
@endsection
