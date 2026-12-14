<!DOCTYPE html>
<html lang="vi">
<body style="font-family:Arial,sans-serif;color:#292524;line-height:1.6;max-width:620px;margin:auto;padding:24px">
    <h2 style="color:#397a63">{{ $event === 'paid' ? 'Thanh toán thành công' : 'Đặt hàng thành công' }}</h2>
    <p>Xin chào {{ $order->customer_name }},</p>
    @if($event === 'paid')
        <p>Shine Beauty đã xác nhận thanh toán cho đơn hàng của bạn.</p>
    @else
        <p>Shine Beauty đã nhận đơn hàng của bạn. {{ $order->isQrPayment() ? 'Đơn hàng đang chờ xác nhận thanh toán.' : 'Đơn hàng sẽ được xử lý sau khi cửa hàng xác nhận.' }}</p>
    @endif
    <p><strong>Mã đơn:</strong> {{ $order->order_code }}<br>
       <strong>Người nhận:</strong> {{ $order->customer_name }}<br>
       <strong>Địa chỉ:</strong> {{ $order->address }}<br>
       <strong>Tổng tiền:</strong> {{ number_format($order->total_amount, 0, ',', '.') }}₫</p>
    <h3>Sản phẩm</h3>
    <ul>
        @foreach($order->items as $item)
            <li>{{ $item->product?->name ?? 'Sản phẩm' }} × {{ $item->quantity }} — {{ number_format($item->price * $item->quantity, 0, ',', '.') }}₫</li>
        @endforeach
    </ul>
    <p>Cảm ơn bạn đã mua sắm tại Shine Beauty.</p>
</body>
</html>
