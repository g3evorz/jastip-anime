<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderRejectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_index_renders_cleanly_when_empty(): void
    {
        $seller = User::factory()->create(['role' => 'penjual']);
        $buyer = User::factory()->create(['role' => 'pembeli']);

        $this->actingAs($seller)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Belum ada transaksi pesanan.');

        $this->actingAs($buyer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Belum ada transaksi pesanan.');
    }

    public function test_seller_can_reject_waiting_order_and_restore_product_stock(): void
    {
        $seller = User::factory()->create(['role' => 'penjual']);
        $buyer = User::factory()->create(['role' => 'pembeli']);

        $product = Product::create([
            'seller_id' => $seller->id,
            'nama_produk' => 'Nendoroid Frieren',
            'judul_anime' => 'Sousou no Frieren',
            'jenis_merch' => 'Nendoroid',
            'gambar' => 'products/frieren.png',
            'harga' => 800000,
            'stok' => 5,
        ]);

        $this->actingAs($buyer)->post(route('orders.store', $product->id), [
            'jumlah' => 2,
            'catatan_alamat' => 'Jl. Sakura No. 10, Bandung',
        ])->assertRedirect(route('orders.index'));

        $product->refresh();
        $this->assertSame(3, $product->stok);

        $order = Order::firstOrFail();
        $this->assertSame('menunggu', $order->status);

        $sellerOrdersPage = $this->actingAs($seller)->get(route('orders.index'));
        $sellerOrdersPage->assertOk();
        $sellerOrdersPage->assertSee(route('orders.tolak', $order->id));
        $sellerOrdersPage->assertSee(route('orders.terima', $order->id));
        $sellerOrdersPage->assertSee(route('orders.show', $order->id));

        $rejectResponse = $this->actingAs($seller)
            ->from(route('orders.index'))
            ->patch(route('orders.tolak', $order->id));

        $rejectResponse->assertRedirect(route('orders.index'));
        $rejectResponse->assertSessionHas('success');

        $order->refresh();
        $product->refresh();

        $this->assertSame('ditolak', $order->status);
        $this->assertSame(5, $product->stok);

        $this->actingAs($seller)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertDontSee('Diterima ');

        $this->actingAs($buyer)
            ->get(route('orders.show', $order->id))
            ->assertOk()
            ->assertSee($product->gambar_url, false)
            ->assertSee('Ditolak');
    }

    public function test_rejected_or_accepted_order_cannot_be_processed_again(): void
    {
        $seller = User::factory()->create(['role' => 'penjual']);
        $buyer = User::factory()->create(['role' => 'pembeli']);

        $product = Product::create([
            'seller_id' => $seller->id,
            'nama_produk' => 'Acrylic Stand Fern',
            'judul_anime' => 'Sousou no Frieren',
            'jenis_merch' => 'Acrylic Stand',
            'harga' => 240000,
            'stok' => 10,
        ]);

        $this->actingAs($buyer)->post(route('orders.store', $product->id), [
            'jumlah' => 3,
            'catatan_alamat' => 'Jl. Melati No. 5, Jakarta',
        ]);

        $order = Order::firstOrFail();

        $this->actingAs($seller)->patch(route('orders.tolak', $order->id));
        $this->assertSame(10, $product->fresh()->stok);

        // Second rejection must not restore stock again
        $secondReject = $this->actingAs($seller)->patch(route('orders.tolak', $order->id));
        $secondReject->assertSessionHas('error');
        $this->assertSame(10, $product->fresh()->stok);
        $this->assertSame('ditolak', $order->fresh()->status);

        // Cannot accept an already rejected order
        $acceptRejected = $this->actingAs($seller)->patch(route('orders.terima', $order->id));
        $acceptRejected->assertSessionHas('error');
        $this->assertSame('ditolak', $order->fresh()->status);
    }

    public function test_buyer_cannot_reject_order_or_view_another_buyers_order(): void
    {
        $seller = User::factory()->create(['role' => 'penjual']);
        $buyerOne = User::factory()->create(['role' => 'pembeli']);
        $buyerTwo = User::factory()->create(['role' => 'pembeli']);

        $product = Product::create([
            'seller_id' => $seller->id,
            'nama_produk' => 'Keychain Stark',
            'judul_anime' => 'Sousou no Frieren',
            'jenis_merch' => 'Keychain',
            'harga' => 100000,
            'stok' => 4,
        ]);

        $this->actingAs($buyerOne)->post(route('orders.store', $product->id), [
            'jumlah' => 1,
            'catatan_alamat' => 'Surabaya',
        ]);

        $order = Order::firstOrFail();

        $this->actingAs($buyerOne)
            ->patch(route('orders.tolak', $order->id))
            ->assertForbidden();

        $this->actingAs($buyerTwo)
            ->get(route('orders.show', $order->id))
            ->assertForbidden();
    }
}
