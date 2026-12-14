<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'penjual';
    }

    public function rules(): array
    {
        return [
            'nama_produk' => ['required', 'string', 'max:150'],
            'judul_anime' => ['required', 'string', 'max:150'],
            'jenis_merch' => ['required', 'string', 'max:80'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'harga' => ['required', 'integer', 'min:1'],
            'stok' => ['required', 'integer', 'min:1'],
            'deskripsi' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_produk.required' => 'Nama produk wajib diisi.',
            'judul_anime.required' => 'Judul anime wajib diisi.',
            'jenis_merch.required' => 'Jenis merch wajib diisi.',
            'gambar.image' => 'File harus berupa gambar.',
            'gambar.mimes' => 'Format gambar harus jpg, jpeg, png, atau webp.',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.integer' => 'Harga harus berupa angka.',
            'harga.min' => 'Harga minimal 1.',
            'stok.required' => 'Stok wajib diisi.',
            'stok.integer' => 'Stok harus berupa angka.',
            'stok.min' => 'Stok minimal 1.',
        ];
    }
}
