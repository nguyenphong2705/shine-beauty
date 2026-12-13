<?php

namespace App\Http\Middleware;

use App\Models\Product;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RemoveUnavailableCartItems
{
    public function handle(Request $request, Closure $next): Response
    {
        $cart = $request->session()->get('cart', []);
        if (!$cart) {
            return $next($request);
        }

        $availableIds = Product::visible()->whereIn('id', collect($cart)->pluck('id'))->pluck('id')->map(fn ($id) => (int) $id)->all();
        $filtered = array_filter($cart, fn ($item) => in_array((int) ($item['id'] ?? 0), $availableIds, true));

        if (count($filtered) !== count($cart)) {
            $request->session()->put('cart', $filtered);
            $message = 'Một số sản phẩm không còn được bán đã được bỏ khỏi giỏ hàng. Vui lòng kiểm tra lại đơn hàng.';
            if ($request->routeIs('checkout.store')) {
                return redirect()->route('checkout.index')->with('error', $message);
            }
            $request->session()->flash('error', $message);
        }

        return $next($request);
    }
}
