<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_navbar_displays_cart_section_with_item_count_for_buyer_only(): void
    {
        $seller = User::factory()->create(['role' => 'penjual']);
        $buyer = User::factory()->create(['role' => 'pembeli']);

        $product = Product::create([
            'seller_id' => $seller->id,
            'nama_produk' => 'Nendoroid Frieren',
            'judul_anime' => 'Sousou no Frieren',
            'jenis_merch' => 'Nendoroid',
            'harga' => 750000,
            'stok' => 5,
        ]);

        // Guest should not see cart link
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee(route('cart.index'));

        // Seller should not see cart link
        $this->actingAs($seller)
            ->get(route('products.index'))
            ->assertOk()
            ->assertDontSee(route('cart.index'));

        // Buyer sees cart section with count 0 initially
        $this->actingAs($buyer)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee(route('cart.index'))
            ->assertSee('Keranjang')
            ->assertSeeInOrder(['Keranjang', '0']);

        // Add 3 items and verify navbar badge updates to 3
        $this->actingAs($buyer)
            ->post(route('cart.add', $product->id), ['jumlah' => 3])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($buyer)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSeeInOrder(['Keranjang', '3']);
    }

    public function test_buyer_can_manage_cart_and_checkout_splits_orders_per_seller(): void
    {
        $sellerOne = User::factory()->create(['role' => 'penjual']);
        $sellerTwo = User::factory()->create(['role' => 'penjual']);
        $buyer = User::factory()->create(['role' => 'pembeli']);

        $productOne = Product::create([
            'seller_id' => $sellerOne->id,
            'nama_produk' => 'Nendoroid Gojo',
            'judul_anime' => 'Jujutsu Kaisen',
            'jenis_merch' => 'Nendoroid',
            'harga' => 800000,
            'stok' => 5,
        ]);

        $productTwo = Product::create([
            'seller_id' => $sellerTwo->id,
            'nama_produk' => 'Keychain Bocchi',
            'judul_anime' => 'Bocchi the Rock!',
            'jenis_merch' => 'Keychain',
            'harga' => 100000,
            'stok' => 10,
        ]);

        $this->actingAs($buyer)
            ->post(route('cart.add', $productOne->id), ['jumlah' => 2])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($buyer)
            ->post(route('cart.add', $productTwo->id), ['jumlah' => 1])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($buyer)
            ->patch(route('cart.update', $productTwo->id), ['jumlah' => 3])
            ->assertRedirect();

        $this->actingAs($buyer)
            ->post(route('cart.checkout'), [
                'catatan_alamat' => 'Jl. Akihabara No. 9, Jakarta',
            ])
            ->assertRedirect(route('orders.index'));

        $this->assertSame([], session('cart', []));
        $this->assertSame(2, Order::count());
        $this->assertSame(3, $productOne->fresh()->stok);
        $this->assertSame(7, $productTwo->fresh()->stok);
    }

    public function test_checkout_rejects_cart_when_stock_is_no_longer_sufficient(): void
    {
        $seller = User::factory()->create(['role' => 'penjual']);
        $buyer = User::factory()->create(['role' => 'pembeli']);

        $product = Product::create([
            'seller_id' => $seller->id,
            'nama_produk' => 'Nendoroid Frieren',
            'judul_anime' => 'Sousou no Frieren',
            'jenis_merch' => 'Nendoroid',
            'harga' => 750000,
            'stok' => 5,
        ]);

        $this->actingAs($buyer)
            ->post(route('cart.add', $product->id), ['jumlah' => 4])
            ->assertRedirect(route('cart.index'));

        $product->update(['stok' => 2]);

        $response = $this->actingAs($buyer)
            ->from(route('cart.index'))
            ->post(route('cart.checkout'), [
                'catatan_alamat' => 'Jl. Akihabara No. 9, Jakarta',
            ]);

        $response->assertRedirect(route('cart.index'));
        $response->assertSessionHas('error', 'Stok "Nendoroid Frieren" tidak cukup (tersisa 2).');

        $this->assertSame(0, Order::count());
        $this->assertSame(2, $product->fresh()->stok);
        $this->assertSame([$product->id => 4], session('cart'));
    }

    public function test_direct_purchase_rejects_quantity_above_available_stock(): void
    {
        $seller = User::factory()->create(['role' => 'penjual']);
        $buyer = User::factory()->create(['role' => 'pembeli']);

        $product = Product::create([
            'seller_id' => $seller->id,
            'nama_produk' => 'Acrylic Stand Fern',
            'judul_anime' => 'Sousou no Frieren',
            'jenis_merch' => 'Acrylic Stand',
            'harga' => 240000,
            'stok' => 2,
        ]);

        $response = $this->actingAs($buyer)
            ->from(route('products.show', $product->id))
            ->post(route('orders.store', $product->id), [
                'jumlah' => 3,
                'catatan_alamat' => 'Jl. Melati No. 5, Jakarta',
            ]);

        $response->assertRedirect(route('products.show', $product->id));
        $response->assertSessionHas('error', 'Stok tidak mencukupi. Sisa stok: 2.');

        $this->assertSame(0, Order::count());
        $this->assertSame(2, $product->fresh()->stok);
    }

    public function test_seller_cannot_access_cart_routes(): void
    {
        $seller = User::factory()->create(['role' => 'penjual']);

        $this->actingAs($seller)
            ->get(route('cart.index'))
            ->assertForbidden();
    }
}
