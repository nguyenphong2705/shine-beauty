<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public string $event)
    {
    }

    public function build(): self
    {
        $subject = $this->event === 'paid' ? 'Thanh toán thành công' : 'Đặt hàng thành công';

        return $this->subject("[Shine Beauty] {$subject} - {$this->order->order_code}")
            ->view('emails.order-notification');
    }
}
