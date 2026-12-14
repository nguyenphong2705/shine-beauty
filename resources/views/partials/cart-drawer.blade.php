    <div id="cart-drawer" class="fixed inset-0 z-50 {{ session('open_cart_drawer') ? '' : 'hidden' }}">
        <div class="fixed inset-0 bg-stone-900/40 backdrop-blur-xs" onclick="document.getElementById('cart-drawer').classList.add('hidden')"></div>
        <aside class="fixed top-0 right-0 h-full w-full max-w-md bg-[#F5FAF7] shadow-2xl border-l border-sage-100 flex flex-col justify-between z-10">
            <div class="p-6 border-b border-sage-100 flex items-center justify-between bg-white">
                <div>
                    <h2 class="font-serif text-xl font-bold text-stone-800">Giỏ Hàng Mỹ Phẩm</h2>
                    <p class="text-xs text-stone-500">{{ $cartCount }} sản phẩm đã chọn</p>
                </div>
                <button type="button" onclick="document.getElementById('cart-drawer').classList.add('hidden')" class="p-2 rounded-full hover:bg-sage-50 text-stone-500 font-bold">✕</button>
            </div>

            <div class="flex-1 overflow-y-auto p-6 space-y-4">
                @forelse($cart as $item)
                    <div class="flex gap-4 bg-white p-3.5 rounded-2xl border border-sage-100 shadow-xs">
                        <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="w-20 h-20 rounded-xl object-cover bg-sage-50 flex-shrink-0">
                        <div class="flex-1 min-w-0">
                            <p class="text-[11px] font-bold uppercase text-sage-500">{{ $item['brand_name'] ?? 'Shine' }}</p>
                            <a href="{{ route('products.show', $item['slug']) }}" class="text-sm font-semibold text-stone-800 hover:text-sage-600 line-clamp-1">{{ $item['name'] }}</a>
                            <p class="text-xs text-stone-400">{{ $item['volume'] }} • {{ $item['skin_type'] }}</p>
                            <p class="text-sm font-bold text-sage-600 mt-1">
                                {{ number_format($item['price'] * $item['quantity'], 0, ',', '.') }}₫
                                @if($item['quantity'] > 1)
                                    <span class="text-[11px] font-normal text-stone-400">({{ number_format($item['price'], 0, ',', '.') }}₫ x {{ $item['quantity'] }})</span>
                                @endif
                            </p>
                            <div class="flex items-center justify-between mt-2">
                                <div class="inline-flex items-center border border-sage-200 rounded-full bg-[#F5FAF7] px-1 py-0.5">
                                    <form action="{{ route('cart.update') }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $item['id'] }}">
                                        <input type="hidden" name="quantity" value="{{ $item['quantity'] - 1 }}">
                                        <input type="hidden" name="open_drawer" value="1">
                                        <button type="submit" title="Giảm 1 sản phẩm" class="w-6 h-6 rounded-full hover:bg-sage-200/70 text-stone-700 hover:text-sage-700 font-bold text-xs flex items-center justify-center transition cursor-pointer">−</button>
                                    </form>
                                    <span class="w-7 text-center text-xs font-bold text-stone-800">{{ $item['quantity'] }}</span>
                                    <form action="{{ route('cart.update') }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $item['id'] }}">
                                        <input type="hidden" name="quantity" value="{{ $item['quantity'] + 1 }}">
                                        <input type="hidden" name="open_drawer" value="1">
                                        <button type="submit" title="Tăng 1 sản phẩm" class="w-6 h-6 rounded-full hover:bg-sage-200/70 text-stone-700 hover:text-sage-700 font-bold text-xs flex items-center justify-center transition cursor-pointer">+</button>
                                    </form>
                                </div>
                                <form action="{{ route('cart.remove') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $item['id'] }}">
                                    <input type="hidden" name="open_drawer" value="1">
                                    <button type="submit" class="text-xs text-stone-400 hover:text-red-500 cursor-pointer">Xóa</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-16 space-y-3">
                        <p class="font-serif text-lg font-semibold text-stone-700">Giỏ hàng của bạn đang trống</p>
                        <p class="text-xs text-stone-400">Hãy khám phá các dòng serum, kem dưỡng và son môi chính hãng.</p>
                    </div>
                @endforelse
            </div>

            @if(count($cart) > 0)
                @php
                    $drawerFreeShipThreshold = \App\Services\CheckoutService::FREE_SHIPPING_THRESHOLD;
                    $drawerStandardFee = \App\Services\CheckoutService::STANDARD_SHIPPING_FEE;
                    $drawerShippingFee = $cartTotal < $drawerFreeShipThreshold ? $drawerStandardFee : 0;
                    $drawerFreeShipDiff = max(0, $drawerFreeShipThreshold - $cartTotal);
                    $drawerProgressPercent = min(100, (int) round(($cartTotal / $drawerFreeShipThreshold) * 100));
                @endphp
                <div class="p-6 bg-white border-t border-sage-100 space-y-3.5">
                    <div class="{{ $drawerFreeShipDiff > 0 ? 'bg-terracotta-50/80 border-terracotta-200' : 'bg-[#F5FAF7] border-sage-100' }} border rounded-2xl p-3 space-y-1.5 text-xs">
                        @if($drawerFreeShipDiff > 0)
                            <p class="text-terracotta-900">
                                🚚 Mua thêm <strong class="text-terracotta-600 font-bold">{{ number_format($drawerFreeShipDiff, 0, ',', '.') }}₫</strong> để được <strong>Miễn phí vận chuyển toàn quốc</strong> (đơn từ {{ number_format($drawerFreeShipThreshold, 0, ',', '.') }}₫)
                            </p>
                        @else
                            <p class="text-emerald-700 font-semibold">
                                ✨ Đơn hàng đủ điều kiện <strong>Miễn phí vận chuyển toàn quốc</strong>!
                            </p>
                        @endif
                        <div class="w-full h-2 {{ $drawerFreeShipDiff > 0 ? 'bg-terracotta-100' : 'bg-sage-100' }} rounded-full overflow-hidden">
                            <div class="h-full {{ $drawerFreeShipDiff > 0 ? 'bg-terracotta-600' : 'bg-sage-500' }} rounded-full transition-all duration-300" style="width: {{ $drawerProgressPercent }}%"></div>
                        </div>
                    </div>

                    <div class="space-y-1.5 text-xs text-stone-500">
                        <div class="flex items-center justify-between">
                            <span>Tạm tính:</span>
                            <span class="font-semibold text-stone-700">{{ number_format($cartTotal, 0, ',', '.') }}₫</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>Phí vận chuyển toàn quốc:</span>
                            @if($drawerShippingFee > 0)
                                <span class="font-semibold text-amber-600">+{{ number_format($drawerShippingFee, 0, ',', '.') }}₫</span>
                            @else
                                <span class="font-semibold text-emerald-600">Miễn phí (0₫)</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-base font-bold pt-2 border-t border-sage-100">
                        <span>Tổng dự kiến:</span>
                        <span class="text-sage-600 text-lg">{{ number_format($cartTotal + $drawerShippingFee, 0, ',', '.') }}₫</span>
                    </div>
                    <a href="{{ route('checkout.index') }}" class="block w-full text-center bg-sage-500 hover:bg-sage-600 text-white font-semibold py-3.5 rounded-full shadow-md shadow-sage-200 transition">
                        Tiến Hành Thanh Toán →
                    </a>
                </div>
            @endif
        </aside>
    </div>
