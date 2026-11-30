@extends('layouts.app')

@section('title', $product->nama_produk)

@section('content')
    <div class="max-w-3xl mx-auto rounded-xl bg-white p-6 sm:p-8 shadow-sm border border-slate-200">
        <a href="{{ route('products.index') }}" class="text-sm text-indigo-700 hover:underline">&larr; Kembali ke Katalog</a>

        @if ($product->gambar_url)
            <img src="{{ $product->gambar_url }}" alt="{{ $product->nama_produk }}"
                 class="mt-4 w-full max-h-96 object-contain rounded-xl bg-slate-100">
        @else
            <div class="mt-4 w-full h-56 rounded-xl bg-slate-100 flex items-center justify-center text-sm text-slate-400">
                Tidak ada foto merch
            </div>
        @endif

        <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
            <span class="rounded-full bg-indigo-50 px-3 py-1 font-medium text-indigo-800">{{ $product->judul_anime }}</span>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-slate-700">{{ $product->jenis_merch }}</span>
            <span class="text-slate-500">Penjual: {{ $product->seller->name ?? 'Penjual' }}</span>
        </div>

        <h1 class="text-2xl font-bold text-slate-900 mt-2">{{ $product->nama_produk }}</h1>
        <p class="text-xl font-bold text-indigo-950 mt-2">Rp {{ number_format($product->harga, 0, ',', '.') }}</p>
        <p class="text-sm text-slate-500 mt-1">Stok tersedia: {{ $product->stok }}</p>

        <p class="mt-4 text-sm text-slate-700 leading-relaxed">
            {{ $product->deskripsi ?? 'Tidak ada deskripsi tambahan.' }}
        </p>

        @if (auth()->user()->can('update', $product) || auth()->user()->can('delete', $product))
            <div class="mt-6 pt-4 border-t border-slate-200 flex items-center gap-3">
                @can('update', $product)
                    <a href="{{ route('products.edit', $product->id) }}"
                       class="rounded-lg bg-indigo-900 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-800">
                        Edit Merch
                    </a>
                @endcan

                @can('delete', $product)
                    <form action="{{ route('products.destroy', $product->id) }}" method="POST"
                          onsubmit="return confirm('Yakin ingin menghapus merch ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 cursor-pointer">
                            Hapus Merch
                        </button>
                    </form>
                @endcan
            </div>
        @endif

        @if (auth()->user()->role === 'pembeli')
            <div class="mt-8 pt-6 border-t border-slate-200">
                <h2 class="text-lg font-bold text-indigo-950 mb-4">Form Pembelian Merch</h2>

                @if ($product->stok > 0)
                <form action="{{ route('orders.store', $product->id) }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="jumlah" class="block text-sm font-medium mb-1">Jumlah</label>
                        <input type="number" name="jumlah" id="jumlah" value="{{ old('jumlah', 1) }}"
                               min="1" max="{{ $product->stok }}"
                               class="w-full sm:w-40 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
                        @error('jumlah')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="catatan_alamat" class="block text-sm font-medium mb-1">Catatan &amp; Alamat Pengiriman (untuk Beli Langsung)</label>
                        <textarea name="catatan_alamat" id="catatan_alamat" rows="3"
                                  placeholder="Tulis alamat lengkap dan catatan pengiriman..."
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">{{ old('catatan_alamat') }}</textarea>
                        @error('catatan_alamat')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit"
                                class="rounded-lg bg-amber-400 px-5 py-2.5 text-sm font-semibold text-slate-950 hover:bg-amber-300 cursor-pointer">
                            Beli Sekarang
                        </button>

                        <button type="submit"
                                formaction="{{ route('cart.add', $product->id) }}"
                                class="rounded-lg bg-indigo-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 cursor-pointer">
                            Masukkan ke Keranjang
                        </button>
                    </div>
                </form>
                @else
                    <p class="text-sm font-medium text-rose-600">Stok produk sedang habis.</p>
                @endif
            </div>
        @endif
    </div>
@endsection
