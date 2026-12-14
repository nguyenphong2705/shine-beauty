<?php

namespace App\Services;

use App\Mail\OrderNotificationMail;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class OrderEmailService
{
    public function send(Order $order, string $event): void
    {
        $email = $order->customer_email ?: $order->user?->email;
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        try {
            Mail::to($email)->send(new OrderNotificationMail($order, $event));
        } catch (Throwable $exception) {
            Log::error('Could not send order notification email', [
                'order_id' => $order->id,
                'event' => $event,
                'error_type' => get_class($exception),
            ]);
        }
    }
}
