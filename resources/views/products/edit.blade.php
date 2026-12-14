@extends('layouts.app')

@section('title', 'Edit Merch — ' . $product->nama_produk)

@section('content')
    <div class="max-w-xl mx-auto rounded-xl bg-white p-6 sm:p-8 shadow-sm border border-slate-200">
        <div class="mb-6">
            <a href="{{ route('products.show', $product->id) }}" class="text-sm text-indigo-700 hover:underline">&larr; Kembali ke Detail Merch</a>
            <h1 class="text-2xl font-bold text-indigo-950 mt-2">Edit Merch Anime</h1>
        </div>

        <form action="{{ route('products.update', $product->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="nama_produk" class="block text-sm font-medium mb-1">Nama Produk</label>
                <input type="text" name="nama_produk" id="nama_produk" value="{{ old('nama_produk', $product->nama_produk) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
                @error('nama_produk')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="judul_anime" class="block text-sm font-medium mb-1">Judul Anime</label>
                <input type="text" name="judul_anime" id="judul_anime" value="{{ old('judul_anime', $product->judul_anime) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
                @error('judul_anime')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="jenis_merch" class="block text-sm font-medium mb-1">Jenis Merch</label>
                <input type="text" name="jenis_merch" id="jenis_merch" value="{{ old('jenis_merch', $product->jenis_merch) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
                @error('jenis_merch')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="gambar" class="block text-sm font-medium mb-1">Ganti Foto Merch (Opsional)</label>
                @if ($product->gambar_url)
                    <img src="{{ $product->gambar_url }}" alt="{{ $product->nama_produk }}"
                         class="mb-2 w-36 h-28 object-cover rounded-lg border border-slate-200">
                @endif
                <input type="file" name="gambar" id="gambar" accept="image/jpg,image/jpeg,image/png,image/webp"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-900">
                @error('gambar')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="harga" class="block text-sm font-medium mb-1">Harga (Rp)</label>
                    <input type="number" name="harga" id="harga" value="{{ old('harga', $product->harga) }}" min="1"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
                    @error('harga')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="stok" class="block text-sm font-medium mb-1">Stok</label>
                    <input type="number" name="stok" id="stok" value="{{ old('stok', $product->stok) }}" min="0"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
                    @error('stok')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="deskripsi" class="block text-sm font-medium mb-1">Deskripsi (Opsional)</label>
                <textarea name="deskripsi" id="deskripsi" rows="3"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">{{ old('deskripsi', $product->deskripsi) }}</textarea>
                @error('deskripsi')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                    class="w-full rounded-lg bg-indigo-900 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 cursor-pointer">
                Simpan Perubahan
            </button>
        </form>
    </div>
@endsection
