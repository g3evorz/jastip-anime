<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE orders DROP CONSTRAINT IF EXISTS orders_status_check');
            DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN ('menunggu', 'diterima', 'ditolak', 'selesai', 'dibatalkan'))");

            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', ['menunggu', 'diterima', 'ditolak', 'selesai', 'dibatalkan'])
                ->default('menunggu')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('orders')
            ->where('status', 'dibatalkan')
            ->update(['status' => 'ditolak']);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE orders DROP CONSTRAINT IF EXISTS orders_status_check');
            DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN ('menunggu', 'diterima', 'ditolak', 'selesai'))");

            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', ['menunggu', 'diterima', 'ditolak', 'selesai'])
                ->default('menunggu')
                ->change();
        });
    }
};
