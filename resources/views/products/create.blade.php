@extends('layouts.app')

@section('title', 'Tambah Merch Anime')

@section('content')
    <div class="max-w-xl mx-auto rounded-xl bg-white p-6 sm:p-8 shadow-sm border border-slate-200">
        <div class="mb-6">
            <a href="{{ route('products.index') }}" class="text-sm text-indigo-700 hover:underline">&larr; Kembali ke Katalog</a>
            <h1 class="text-2xl font-bold text-indigo-950 mt-2">Tambah Merch Anime</h1>
        </div>

        <form action="{{ route('products.store') }}" method="POST" class="space-y-4" enctype="multipart/form-data">
            @csrf

            <div>
                <label for="gambar" class="block text-sm font-medium mb-1">Foto Produk Merch (Opsional)</label>
                <input type="file" name="gambar" id="gambar" accept="image/jpg,image/jpeg,image/png,image/webp"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-900 hover:file:bg-indigo-100">
                <p class="mt-1 text-xs text-slate-500">Format JPG, JPEG, PNG, atau WEBP (maks. 2 MB).</p>
                @error('gambar')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="nama_produk" class="block text-sm font-medium mb-1">Nama Produk</label>
                <input type="text" name="nama_produk" id="nama_produk" value="{{ old('nama_produk') }}"
                       placeholder="Contoh: Nendoroid Gojo Satoru"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
                @error('nama_produk')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="judul_anime" class="block text-sm font-medium mb-1">Judul Anime</label>
                <input type="text" name="judul_anime" id="judul_anime" value="{{ old('judul_anime') }}"
                       placeholder="Contoh: Jujutsu Kaisen"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
                @error('judul_anime')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="jenis_merch" class="block text-sm font-medium mb-1">Jenis Merch</label>
                <input type="text" name="jenis_merch" id="jenis_merch" value="{{ old('jenis_merch') }}"
                       placeholder="Contoh: Nendoroid / Acrylic Stand / Keychain"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
                @error('jenis_merch')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="harga" class="block text-sm font-medium mb-1">Harga (Rp)</label>
                    <input type="number" name="harga" id="harga" value="{{ old('harga') }}" min="1"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
                    @error('harga')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="stok" class="block text-sm font-medium mb-1">Stok</label>
                    <input type="number" name="stok" id="stok" value="{{ old('stok', 1) }}" min="1"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
                    @error('stok')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="deskripsi" class="block text-sm font-medium mb-1">Deskripsi (Opsional)</label>
                <textarea name="deskripsi" id="deskripsi" rows="3"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">{{ old('deskripsi') }}</textarea>
                @error('deskripsi')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                    class="w-full rounded-lg bg-indigo-900 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 cursor-pointer">
                Simpan Merch
            </button>
        </form>
    </div>
@endsection
