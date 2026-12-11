@extends('layouts.app')

@section('title', 'Ưu Đãi | SHINE Beauty')

@section('content')
<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
    <div class="text-center mb-10">
        <h1 class="font-serif text-3xl sm:text-4xl font-bold text-stone-800">{{ __('Ưu Đãi') }}</h1>
        <p class="mt-3 text-stone-500">{{ __('Khám phá các mã giảm giá đang có tại SHINE Beauty.') }}</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($coupons as $coupon)
            <article class="rounded-2xl border border-sage-200 bg-white p-6 shadow-sm">
                <p class="text-sage-600 font-bold text-xl">{{ __('Giảm') }} {{ $coupon->discount_percent }}%</p>
                <p class="mt-2 font-bold text-stone-800">{{ $coupon->code }}</p>
                @if($coupon->description)<p class="mt-2 text-sm text-stone-600">{{ $coupon->description }}</p>@endif
                <p class="mt-3 text-sm text-stone-500">{{ __('Đơn tối thiểu') }}: {{ number_format($coupon->min_order_amount, 0, ',', '.') }}₫</p>
                <p class="mt-1 text-sm text-stone-500">{{ __('Hạn sử dụng') }}: {{ $coupon->expires_at->format('d/m/Y') }}</p>
            </article>
        @empty
            <p class="text-center text-stone-500 sm:col-span-2 lg:col-span-3">{{ __('Hiện chưa có mã giảm giá nào.') }}</p>
        @endforelse
    </div>
</main>
@endsection
