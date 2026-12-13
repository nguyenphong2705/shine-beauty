<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use RuntimeException;
use Tests\TestCase;

class CartAvailabilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_hidden_product_is_removed_from_session_and_cannot_be_ordered(): void
    {
        $category = Category::query()->firstOrFail();
        $brand = Brand::query()->firstOrFail();
        $product = Product::query()->create([
            'sku' => 'hidden-test-'.uniqid(), 'name' => 'Hidden test product',
            'slug' => 'hidden-test-'.uniqid(), 'category_id' => $category->id,
            'brand_id' => $brand->id, 'price' => 100000, 'stock' => 10, 'images' => [],
            'description' => 'Test', 'ingredients' => 'Test', 'is_active' => false,
        ]);
        $cart = [$product->id => ['id' => $product->id, 'name' => $product->name, 'price' => 100000, 'quantity' => 1]];

        $this->withSession(['cart' => $cart])->get('/')->assertOk()->assertSessionHas('cart', []);
        $this->post('/gio-hang/them', ['product_id' => $product->id])->assertNotFound();

        $this->expectException(RuntimeException::class);
        app(CheckoutService::class)->placeOrder(['payment_method' => 'COD'], $cart, null, null);
    }

    public function test_flat_shipping_prices_and_free_shipping(): void
    {
        $service = app(CheckoutService::class);
        $this->assertSame(15000, $service->calculateShippingDetails(100000, 100000, 'FLAT_RATE', 'TP. Hồ Chí Minh', 'Quận 1')['fee']);
        $this->assertSame(35000, $service->calculateShippingDetails(100000, 100000, 'FLAT_RATE', 'Đà Nẵng', 'Hải Châu')['fee']);
        $this->assertSame(0, $service->calculateShippingDetails(900000, 900000, 'FLAT_RATE', 'Đà Nẵng', 'Hải Châu')['fee']);
    }
}
