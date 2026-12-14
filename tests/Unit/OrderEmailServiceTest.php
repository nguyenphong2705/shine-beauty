<?php

namespace Tests\Unit;

use App\Mail\OrderNotificationMail;
use App\Models\Order;
use App\Services\OrderEmailService;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderEmailServiceTest extends TestCase
{
    public function test_order_and_payment_emails_are_sent_to_the_order_address(): void
    {
        Mail::fake();
        $order = new Order(['customer_email' => 'customer@example.com', 'customer_name' => 'Khách hàng']);

        app(OrderEmailService::class)->send($order, 'placed');
        app(OrderEmailService::class)->send($order, 'paid');

        Mail::assertSent(OrderNotificationMail::class, fn ($mail) => $mail->event === 'placed' && $mail->hasTo('customer@example.com'));
        Mail::assertSent(OrderNotificationMail::class, fn ($mail) => $mail->event === 'paid' && $mail->hasTo('customer@example.com'));
    }

    public function test_message_renders_order_details(): void
    {
        $order = new Order(['customer_name' => 'Khách hàng', 'order_code' => 'DH123', 'total_amount' => 100000, 'address' => 'TP.HCM', 'payment_method' => 'COD']);
        $order->setRelation('items', collect());

        $html = (new OrderNotificationMail($order, 'placed'))->render();
        $this->assertStringContainsString('DH123', $html);
        $this->assertStringContainsString('100.000', $html);
    }
}
