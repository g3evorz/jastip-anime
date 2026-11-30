@extends('layouts.app')

@section('title', 'Katalog Merch Anime Jepang')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-indigo-950">Katalog Merch Anime Jepang</h1>
            <p class="text-sm text-slate-600">Cari merch berdasarkan nama produk, judul anime, atau jenis merch.</p>
        </div>

        @if (auth()->user()->role === 'penjual')
            <a href="{{ route('products.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-indigo-900 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800">
                + Tambah Merch
            </a>
        @endif
    </div>

    <form action="{{ route('products.index') }}" method="GET" class="mb-6 flex flex-col lg:flex-row gap-2">
        <input type="text" name="search" value="{{ $search }}"
               placeholder="Cari Nendoroid, Frieren, Jujutsu Kaisen, Acrylic..."
               class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm focus:border-indigo-600 focus:outline-none">

        <select name="jenis"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
            <option value="">Semua Jenis</option>
            @foreach ($jenisList as $itemJenis)
                <option value="{{ $itemJenis }}" {{ $jenis === $itemJenis ? 'selected' : '' }}>
                    {{ $itemJenis }}
                </option>
            @endforeach
        </select>

        <select name="sort"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
            <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>Urutkan: Terbaru</option>
            <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Harga: Terendah</option>
            <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Harga: Tertinggi</option>
            <option value="stock_desc" {{ $sort === 'stock_desc' ? 'selected' : '' }}>Stok: Terbanyak</option>
        </select>

        <button type="submit"
                class="rounded-lg bg-indigo-900 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-800 cursor-pointer shrink-0">
            Terapkan
        </button>

        @if ($search || $jenis || ($sort && $sort !== 'latest'))
            <a href="{{ route('products.index') }}"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm text-slate-700 hover:bg-slate-100 flex items-center justify-center shrink-0">
                Reset
            </a>
        @endif
    </form>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @forelse ($products as $product)
            <div class="rounded-xl bg-white p-5 shadow-sm border border-slate-200 flex flex-col justify-between">
                <div>
                    @if ($product->gambar_url)
                        <img src="{{ $product->gambar_url }}" alt="{{ $product->nama_produk }}"
                             class="w-full h-48 object-cover rounded-lg mb-4 bg-slate-100">
                    @else
                        <div class="w-full h-48 rounded-lg mb-4 bg-slate-100 flex items-center justify-center text-xs text-slate-400">
                            Tidak ada foto merch
                        </div>
                    @endif

                    <div class="flex items-center justify-between gap-2 text-xs mb-2">
                        <span class="rounded-full bg-indigo-50 px-2.5 py-1 font-medium text-indigo-800">
                            {{ $product->judul_anime }}
                        </span>
                        <span class="text-slate-500">{{ $product->jenis_merch }}</span>
                    </div>

                    <h2 class="text-lg font-bold text-slate-900">{{ $product->nama_produk }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Penjual: {{ $product->seller->name ?? '-' }}</p>
                    <p class="mt-2 text-sm text-slate-600 line-clamp-2">
                        {{ $product->deskripsi ?? 'Merchandise jastip langsung dari Jepang.' }}
                    </p>
                </div>

                <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between">
                    <div>
                        <div class="text-base font-bold text-indigo-950">
                            Rp {{ number_format($product->harga, 0, ',', '.') }}
                        </div>
                        <div class="flex items-center gap-2 mt-0.5">
                            <span class="text-xs text-slate-500">Stok: {{ $product->stok }}</span>

                            @if ($product->stok <= 0)
                                <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-semibold text-rose-700">
                                    Habis
                                </span>
                            @elseif ($product->stok <= 3)
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                                    Stok Menipis
                                </span>
                            @endif
                        </div>
                    </div>

                    <a href="{{ route('products.show', $product->id) }}"
                       class="rounded-lg bg-amber-400 px-3.5 py-2 text-xs font-semibold text-slate-950 hover:bg-amber-300">
                        {{ auth()->user()->role === 'pembeli' ? 'Beli Merch' : 'Detail' }}
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-xl bg-white p-8 text-center text-sm text-slate-500 border border-slate-200">
                Belum ada produk merch yang sesuai dengan pencarian.
            </div>
        @endforelse
    </div>

    <div class="mt-6">
        {{ $products->links() }}
    </div>
@endsection
