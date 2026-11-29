<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users');
            $table->bigInteger('total_harga')->default(0);
            $table->text('catatan_alamat');
            $table->enum('status', ['menunggu', 'diterima', 'ditolak', 'selesai'])
                ->default('menunggu');
            $table->timestamp('diterima_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
