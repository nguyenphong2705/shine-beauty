<!DOCTYPE html>
<html lang="vi">
<body style="font-family:Arial,sans-serif;color:#292524;line-height:1.6;max-width:620px;margin:auto;padding:24px">
    @php
        $subtotal = $order->items->sum(fn ($item) => $item->price * $item->quantity);
        $discount = (int) ($order->discount_amount ?? 0);
        $afterDiscount = max(0, $subtotal - $discount);
        $vat = $subtotal > 0 ? (int) round($afterDiscount * \App\Services\CheckoutService::VAT_RATE) : 0;
        $shipping = max(0, (int) $order->total_amount - $afterDiscount - $vat);
        $paymentMethod = match ($order->payment_method) {
            'BANK_TRANSFER' => 'Chuyển khoản ngân hàng',
            'MOMO_QR' => 'Ví MoMo',
            default => 'Thanh toán khi nhận hàng (COD)',
        };
    @endphp
    <h2 style="color:#397a63">{{ $event === 'paid' ? 'Thanh toán thành công' : 'Đặt hàng thành công' }}</h2>
    <p>Xin chào {{ $order->customer_name }},</p>
    @if($event === 'paid')
        <p>Shine Beauty đã xác nhận thanh toán cho đơn hàng của bạn.</p>
    @else
        <p>Shine Beauty đã nhận đơn hàng của bạn. {{ $order->isQrPayment() ? 'Đơn hàng đang chờ xác nhận thanh toán.' : 'Đơn hàng sẽ được xử lý sau khi cửa hàng xác nhận.' }}</p>
    @endif
    <p><strong>Mã đơn:</strong> {{ $order->order_code }}<br>
       <strong>Người nhận:</strong> {{ $order->customer_name }}<br>
       <strong>Email liên hệ:</strong> {{ $order->customer_email ?: ($order->user?->email ?? 'Chưa có email') }}<br>
       <strong>Số điện thoại:</strong> {{ $order->phone }}<br>
       <strong>Địa chỉ:</strong> {{ $order->address }}<br>
       <strong>Phương thức thanh toán:</strong> {{ $paymentMethod }}<br>
       <strong>Trạng thái đơn hàng:</strong> {{ $order->display_status_label }}<br>
       <strong>Trạng thái thanh toán:</strong> {{ $order->payment_status_label }}</p>
    <h3>Sản phẩm</h3>
    <ul>
        @foreach($order->items as $item)
            <li>{{ $item->product?->name ?? 'Sản phẩm' }} × {{ $item->quantity }} — {{ number_format($item->price * $item->quantity, 0, ',', '.') }}₫</li>
        @endforeach
    </ul>
    <p>Tạm tính sản phẩm: {{ number_format($subtotal, 0, ',', '.') }}₫<br>
       @if($order->coupon_code && $discount > 0)
           Voucher ({{ $order->coupon_code }}): -{{ number_format($discount, 0, ',', '.') }}₫<br>
       @endif
       Thuế VAT (10%): +{{ number_format($vat, 0, ',', '.') }}₫<br>
       Phí vận chuyển: {{ $shipping > 0 ? number_format($shipping, 0, ',', '.') . '₫' : 'Miễn phí (0₫)' }}<br>
       <strong>Tổng thanh toán: {{ number_format($order->total_amount, 0, ',', '.') }}₫</strong></p>
    <p>Cảm ơn bạn đã mua sắm tại Shine Beauty.</p>
</body>
</html>
