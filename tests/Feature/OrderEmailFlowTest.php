<?php

namespace Tests\Feature;

use App\Mail\OrderNotificationMail;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\CheckoutService;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderEmailFlowTest extends TestCase
{
    public function test_order_and_payment_send_email_after_commit(): void
    {
        if (env('RUN_ORDER_EMAIL_INTEGRATION') !== '1') {
            $this->markTestSkipped('Run only against a dedicated disposable database.');
        }
        Mail::fake();
        $category = Category::create(['name' => 'Demo', 'slug' => 'email-demo', 'image' => 'https://example.com/c.png']);
        $brand = Brand::create(['name' => 'Demo', 'origin' => 'VN', 'logo' => 'https://example.com/b.png']);
        $product = Product::create([
            'sku' => 'EMAIL-TEST', 'category_id' => $category->id, 'brand_id' => $brand->id,
            'name' => 'Sản phẩm thử', 'slug' => 'email-test', 'price' => 100000, 'stock' => 5,
            'images' => [], 'description' => 'Demo', 'ingredients' => 'Demo',
            'skin_type' => 'Mọi loại da', 'volume' => '30ml', 'is_active' => true,
        ]);

        $order = app(CheckoutService::class)->placeOrder([
            'customer_name' => 'Khách hàng', 'customer_email' => 'customer@example.com',
            'phone' => '0901234567', 'full_address' => 'TP.HCM', 'payment_method' => 'COD',
        ], [['id' => $product->id, 'price' => 100000, 'quantity' => 1]], null, null);

        Mail::assertSent(OrderNotificationMail::class, fn ($mail) => $mail->event === 'placed' && $mail->hasTo('customer@example.com'));
        $order->update(['payment_status' => 'PAID']);
        Mail::assertSent(OrderNotificationMail::class, fn ($mail) => $mail->event === 'paid' && $mail->hasTo('customer@example.com'));
        $order->update(['status' => 'COMPLETED']);
        Mail::assertSentCount(2);
    }
}
