<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    private function fakePng(string $name = 'merch.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    public function test_seller_can_create_product_with_image_and_view_it_in_catalog_and_detail(): void
    {
        Storage::fake('public');

        $seller = User::factory()->create(['role' => 'penjual']);

        $response = $this->actingAs($seller)->post(route('products.store'), [
            'nama_produk' => 'Nendoroid Frieren',
            'judul_anime' => 'Sousou no Frieren',
            'jenis_merch' => 'Nendoroid',
            'gambar' => $this->fakePng('frieren.png'),
            'harga' => 750000,
            'stok' => 4,
            'deskripsi' => 'Kondisi baru MISB.',
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::firstOrFail();
        $this->assertNotNull($product->gambar);
        Storage::disk('public')->assertExists($product->gambar);
        $this->assertSame(asset('storage/'.$product->gambar), $product->gambar_url);

        $indexResponse = $this->actingAs($seller)->get(route('products.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee($product->gambar_url, false);

        $showResponse = $this->actingAs($seller)->get(route('products.show', $product->id));
        $showResponse->assertOk();
        $showResponse->assertSee($product->gambar_url, false);
        $showResponse->assertSee('Edit Merch');
    }

    public function test_product_without_image_displays_placeholder(): void
    {
        $seller = User::factory()->create(['role' => 'penjual']);
        $buyer = User::factory()->create(['role' => 'pembeli']);

        $product = Product::create([
            'seller_id' => $seller->id,
            'nama_produk' => 'Keychain Anya',
            'judul_anime' => 'Spy x Family',
            'jenis_merch' => 'Keychain',
            'harga' => 95000,
            'stok' => 8,
            'deskripsi' => 'Gantungan kunci akrilik.',
        ]);

        $this->assertNull($product->gambar_url);

        $this->actingAs($buyer)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Tidak ada foto merch');

        $this->actingAs($buyer)
            ->get(route('products.show', $product->id))
            ->assertOk()
            ->assertSee('Tidak ada foto merch');
    }

    public function test_seller_can_replace_product_image_and_delete_product_with_image(): void
    {
        Storage::fake('public');

        $seller = User::factory()->create(['role' => 'penjual']);

        $this->actingAs($seller)->post(route('products.store'), [
            'nama_produk' => 'Acrylic Stand Gojo',
            'judul_anime' => 'Jujutsu Kaisen',
            'jenis_merch' => 'Acrylic Stand',
            'gambar' => $this->fakePng('gojo-v1.png'),
            'harga' => 210000,
            'stok' => 5,
        ]);

        $product = Product::firstOrFail();
        $oldImage = $product->gambar;
        Storage::disk('public')->assertExists($oldImage);

        $updateResponse = $this->actingAs($seller)->put(route('products.update', $product->id), [
            'nama_produk' => 'Acrylic Stand Gojo Updated',
            'judul_anime' => 'Jujutsu Kaisen',
            'jenis_merch' => 'Acrylic Stand',
            'gambar' => $this->fakePng('gojo-v2.png'),
            'harga' => 220000,
            'stok' => 3,
        ]);

        $updateResponse->assertRedirect(route('products.show', $product->id));

        $product->refresh();
        $this->assertNotSame($oldImage, $product->gambar);
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($product->gambar);

        $deleteResponse = $this->actingAs($seller)->delete(route('products.destroy', $product->id));
        $deleteResponse->assertRedirect(route('products.index'));

        Storage::disk('public')->assertMissing($product->gambar);
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_invalid_product_image_fails_validation(): void
    {
        Storage::fake('public');

        $seller = User::factory()->create(['role' => 'penjual']);

        $response = $this->actingAs($seller)
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'nama_produk' => 'Poster Anime',
                'judul_anime' => 'One Piece',
                'jenis_merch' => 'Poster',
                'gambar' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
                'harga' => 50000,
                'stok' => 2,
            ]);

        $response->assertRedirect(route('products.create'));
        $response->assertSessionHasErrors('gambar');
    }

    public function test_product_catalog_search_and_jenis_filter_work(): void
    {
        $seller = User::factory()->create(['role' => 'penjual']);
        $buyer = User::factory()->create(['role' => 'pembeli']);

        Product::create([
            'seller_id' => $seller->id,
            'nama_produk' => 'Nendoroid Gojo Satoru',
            'judul_anime' => 'Jujutsu Kaisen',
            'jenis_merch' => 'Nendoroid',
            'harga' => 850000,
            'stok' => 5,
        ]);

        Product::create([
            'seller_id' => $seller->id,
            'nama_produk' => 'Keychain Bocchi',
            'judul_anime' => 'Bocchi the Rock!',
            'jenis_merch' => 'Keychain',
            'harga' => 115000,
            'stok' => 10,
        ]);

        $response = $this->actingAs($buyer)->get(route('products.index', [
            'search' => 'gojo',
            'jenis' => 'Nendoroid',
        ]));

        $response->assertOk();
        $response->assertSee('Nendoroid Gojo Satoru');
        $response->assertDontSee('Keychain Bocchi');
    }
}
