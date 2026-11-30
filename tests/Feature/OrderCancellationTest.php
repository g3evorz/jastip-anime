<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_cancel_waiting_order_and_stock_is_restored(): void
    {
        [$seller, $buyer, $product, $order] = $this->createWaitingOrder();

        $this->assertSame(3, $product->fresh()->stok);

        $response = $this->actingAs($buyer)
            ->from(route('orders.index'))
            ->patch(route('orders.batalkan', $order->id));

        $response->assertRedirect(route('orders.index'));
        $response->assertSessionHas('success');

        $this->assertSame('dibatalkan', $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stok);

        $this->actingAs($buyer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Dibatalkan')
            ->assertDontSee(route('orders.batalkan', $order->id));
    }

    public function test_second_cancellation_does_not_restore_stock_twice(): void
    {
        [, $buyer, $product, $order] = $this->createWaitingOrder();

        $this->actingAs($buyer)->patch(route('orders.batalkan', $order->id));

        $response = $this->actingAs($buyer)
            ->from(route('orders.index'))
            ->patch(route('orders.batalkan', $order->id));

        $response->assertRedirect(route('orders.index'));
        $response->assertSessionHas('error');

        $this->assertSame('dibatalkan', $order->fresh()->status);
        $this->assertSame(5, $product->fresh()->stok);
    }

    public function test_buyer_cannot_cancel_another_buyers_order(): void
    {
        [, , $product, $order] = $this->createWaitingOrder();
        $otherBuyer = User::factory()->create(['role' => 'pembeli']);

        $response = $this->actingAs($otherBuyer)
            ->from(route('orders.index'))
            ->patch(route('orders.batalkan', $order->id));

        $response->assertForbidden();

        $this->assertSame('menunggu', $order->fresh()->status);
        $this->assertSame(3, $product->fresh()->stok);
    }

    public function test_buyer_cannot_cancel_accepted_order(): void
    {
        [$seller, $buyer, $product, $order] = $this->createWaitingOrder();

        $this->actingAs($seller)->patch(route('orders.terima', $order->id));

        $response = $this->actingAs($buyer)
            ->from(route('orders.index'))
            ->patch(route('orders.batalkan', $order->id));

        $response->assertRedirect(route('orders.index'));
        $response->assertSessionHas('error');

        $this->assertSame('diterima', $order->fresh()->status);
        $this->assertSame(3, $product->fresh()->stok);
    }

    public function test_buyer_can_confirm_accepted_order_as_complete(): void
    {
        [$seller, $buyer, , $order] = $this->createWaitingOrder();

        $this->actingAs($seller)->patch(route('orders.terima', $order->id));

        $response = $this->actingAs($buyer)
            ->from(route('orders.index'))
            ->patch(route('orders.selesai', $order->id));

        $response->assertRedirect(route('orders.index'));
        $response->assertSessionHas('success');

        $this->assertSame('selesai', $order->fresh()->status);
    }

    public function test_seller_cannot_cancel_or_complete_order(): void
    {
        [$seller, , $product, $order] = $this->createWaitingOrder();

        $this->actingAs($seller)
            ->patch(route('orders.batalkan', $order->id))
            ->assertForbidden();

        $this->actingAs($seller)
            ->patch(route('orders.selesai', $order->id))
            ->assertForbidden();

        $this->assertSame('menunggu', $order->fresh()->status);
        $this->assertSame(3, $product->fresh()->stok);
    }

    public function test_guest_is_redirected_to_login_when_cancelling_order(): void
    {
        [, , , $order] = $this->createWaitingOrder();

        $this->patch(route('orders.batalkan', $order->id))
            ->assertRedirect('/');
    }

    /**
     * @return array{0: User, 1: User, 2: Product, 3: Order}
     */
    private function createWaitingOrder(): array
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

        $this->actingAs($buyer)->post(route('orders.store', $product->id), [
            'jumlah' => 2,
            'catatan_alamat' => 'Jl. Sakura No. 10, Bandung',
        ])->assertRedirect(route('orders.index'));

        return [$seller, $buyer, $product, Order::firstOrFail()];
    }
}
