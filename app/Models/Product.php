<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'seller_id',
        'nama_produk',
        'judul_anime',
        'jenis_merch',
        'gambar',
        'harga',
        'stok',
        'deskripsi',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    protected function gambarUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->gambar) {
                return null;
            }

            if (str_starts_with($this->gambar, 'http://') || str_starts_with($this->gambar, 'https://')) {
                return $this->gambar;
            }

            return asset('storage/'.ltrim($this->gambar, '/'));
        });
    }
}
