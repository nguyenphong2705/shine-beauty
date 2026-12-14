<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <!-- =====================================================================
         1. CẤU HÌNH META CHUẨN SEO, OPEN GRAPH & TWITTER CARD
         ===================================================================== -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', __('SHINE Beauty | Mỹ Phẩm & Chăm Sóc Da Cao Cấp Chính Hãng'))</title>
    <meta name="description" content="@yield('meta_description', 'SHINE Beauty — Hệ thống phân phối mỹ phẩm cao cấp & chăm sóc da chuẩn khoa học chính hãng 100% từ Pháp, Hàn Quốc, Nhật Bản. Miễn phí vận chuyển toàn quốc cho đơn từ 900.000₫.')">
    <meta name="keywords" content="@yield('meta_keywords', 'mỹ phẩm chính hãng, chăm sóc da, serum, kem dưỡng ẩm, chống nắng, trang điểm, nước hoa, SHINE Beauty')">
    <meta name="author" content="SHINE Beauty Cosmetics">
    <meta name="robots" content="@yield('meta_robots', 'index, follow, max-image-preview:large, max-snippet:-1')">
    <meta name="theme-color" content="#4A947A">

    <!-- Canonical URL & Đa ngôn ngữ (Hreflang) chuẩn SEO -->
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <link rel="alternate" hreflang="vi" href="{{ url()->current() }}">
    <link rel="alternate" hreflang="en" href="{{ url()->current() }}">
    <link rel="alternate" hreflang="x-default" href="{{ url()->current() }}">

    <!-- Open Graph (Facebook / Zalo / Social Sharing) -->
    <meta property="og:site_name" content="SHINE Beauty Cosmetics">
    <meta property="og:locale" content="{{ app()->getLocale() === 'en' ? 'en_US' : 'vi_VN' }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', __('SHINE Beauty | Mỹ Phẩm & Chăm Sóc Da Cao Cấp Chính Hãng'))">
    <meta property="og:description" content="@yield('meta_description', 'SHINE Beauty — Hệ thống phân phối mỹ phẩm cao cấp & chăm sóc da chuẩn khoa học chính hãng 100%. Miễn phí vận chuyển toàn quốc cho đơn từ 900.000₫.')">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta property="og:image" content="@yield('og_image', asset('logo.png'))">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', __('SHINE Beauty | Mỹ Phẩm & Chăm Sóc Da Cao Cấp Chính Hãng'))">
    <meta name="twitter:description" content="@yield('meta_description', 'SHINE Beauty — Hệ thống phân phối mỹ phẩm cao cấp & chăm sóc da chuẩn khoa học chính hãng 100%.')">
    <meta name="twitter:image" content="@yield('og_image', asset('logo.png'))">

    <!-- Favicon & Fonts -->
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=6">
    <link rel="shortcut icon" type="image/png" href="{{ asset('favicon.png') }}?v=6">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}?v=6">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet">

    <!-- =====================================================================
         2. DỮ LIỆU CÓ CẤU TRÚC JSON-LD (SCHEMA.ORG) CHUẨN GOOGLE RICH SNIPPETS
         ===================================================================== -->
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@graph": [
            {
                "@@type": "Store",
                "@@id": "{{ route('home') }}#organization",
                "name": "SHINE Beauty Cosmetics",
                "url": "{{ route('home') }}",
                "logo": "{{ asset('logo.png') }}",
                "image": "{{ asset('logo.png') }}",
                "description": "Hệ thống phân phối mỹ phẩm cao cấp & chăm sóc da chuẩn khoa học chính hãng từ Pháp, Hàn Quốc và Nhật Bản.",
                "telephone": "1900-6868",
                "priceRange": "₫₫",
                "address": {
                    "@@type": "PostalAddress",
                    "streetAddress": "Đường Phạm Văn Chiêu, Phường Thông Tây Hội",
                    "addressLocality": "TP Hồ Chí Minh",
                    "addressCountry": "VN"
                }
            },
            {
                "@@type": "WebSite",
                "@@id": "{{ route('home') }}#website",
                "url": "{{ route('home') }}",
                "name": "SHINE Beauty",
                "publisher": {
                    "@@id": "{{ route('home') }}#organization"
                },
                "potentialAction": {
                    "@@type": "SearchAction",
                    "target": "{{ route('products.index') }}?tim-kiem={search_term_string}",
                    "query-input": "required name=search_term_string"
                }
            }
        ]
    }
    </script>
    @stack('structured_data')
    <style>
        html, body {
            overflow-x: hidden;
            max-width: 100vw;
        }
        body, input, button, select, textarea {
            font-family: 'Be Vietnam Pro', sans-serif;
            font-variant-numeric: tabular-nums;
        }
        h1, h2, h3, h4, h5, h6, .font-serif {
            font-family: 'Be Vietnam Pro', sans-serif;
        }
        .font-sans {
            font-family: 'Be Vietnam Pro', sans-serif;
        }
        :lang(vi) h1, :lang(vi) h2, :lang(vi) h3,
        :lang(vi) h4, :lang(vi) h5, :lang(vi) h6 {
            line-height: 1.3;
        }
        :lang(vi) p {
            line-height: 1.55;
        }
        nav[aria-label="Điều hướng nhanh trên thiết bị di động"] > a {
            flex-shrink: 0;
        }
        .header-search { position: relative; min-width: 0; }
        .header-search input { width: 100%; min-width: 0; border: 1px solid #cbded1; border-radius: 0; padding: .5rem 2.5rem .5rem .75rem; font-size: .875rem; background: white; }
        .header-search-submit { position: absolute; top: 0; right: 0; height: 100%; width: 2.5rem; display: flex; align-items: center; justify-content: center; cursor: pointer; }
        .header-search-submit img { width: 18px; height: 18px; object-fit: contain; }
        .header-search-results { position: absolute; top: calc(100% + .5rem); right: 0; width: min(22rem, 90vw); max-height: 24rem; overflow-y: auto; background: white; border: 1px solid #cbded1; border-radius: 0; box-shadow: 0 10px 20px #0002; z-index: 50; }
        .header-search-results a, .header-search-results p { display: block; padding: .65rem .85rem; font-size: .875rem; }
        .header-search-results a:hover, .header-search-results a:focus { background: #f0f7f2; }
        .header-search-results small { display: block; color: #4a947a; }
        .header-search-results a.search-result-product { display: flex; align-items: center; gap: .85rem; }
        .search-result-product img { width: 56px; height: 56px; flex: 0 0 56px; object-fit: contain; background: #f7faf8; border: 1px solid #edf2ee; }
        .search-result-product span { min-width: 0; }
        .header-search-trigger { display: flex; align-items: center; min-width: 0; overflow: hidden; border: 1px solid #d9d9d9; border-radius: 9999px; background: white; box-shadow: 0 1px 3px #0002; }
        .header-search-trigger input { width: clamp(5rem, 12vw, 10rem); min-width: 0; padding: .55rem .15rem .55rem 1rem; border: 0; outline: 0; background: transparent; font-size: .875rem; cursor: pointer; }
        .header-search-trigger input::placeholder { color: #aaa; opacity: 1; }
        .header-search-trigger:focus-within { outline: 2px solid #89b49d; outline-offset: 2px; }
        .header-search-trigger button { flex: none; margin-right: .25rem; }
        body { overflow-x: clip; }
        .site-header { position: sticky; top: 0; z-index: 40; background: #173d32; border-bottom: 0; box-shadow: 0 2px 10px #173d3220; }
        .site-header-inner { max-width: 1440px; }
        .site-header-logo span { color: white; }
        .brand-wordmark { display: inline-flex; flex-direction: column; align-items: center; color: #fff; line-height: 1; }
        .brand-wordmark .brand-name { font-family: 'Be Vietnam Pro', sans-serif; font-size: 1.55rem; font-weight: 700; letter-spacing: -.04em; }
        .brand-wordmark .brand-beauty { font-family: 'Be Vietnam Pro', sans-serif; font-size: .55rem; font-weight: 400; letter-spacing: .34em; padding-left: .34em; margin-top: .2rem; }
        @media (max-width: 639px) { .brand-wordmark .brand-name { font-size: 1.2rem; } .brand-wordmark .brand-beauty { font-size: .42rem; } }
        .site-header-nav a { position: relative; color: #f5faf7; padding: .75rem 0; font-family: 'Be Vietnam Pro', sans-serif; font-size: 1rem; font-weight: 700; text-transform: uppercase; }
        .site-header-nav a:hover { color: #d4e9db; }
        .site-header-nav a[aria-current="page"]::after { content: ''; position: absolute; left: 0; right: 0; bottom: .25rem; height: 2px; background: #d4e9db; }
        .site-header-actions > a, .site-header-actions > button, .site-header-actions > details > summary { color: white; }
        .site-header-actions > a > img, .site-header-actions > button > img { filter: brightness(0) invert(1); }
        .site-more-menu { position: absolute; right: 0; top: calc(100% + .5rem); z-index: 50; width: min(19rem, calc(100vw - 2rem)); padding: .35rem .6rem; background: white; border: 1px solid #e4e7e5; box-shadow: 0 8px 24px #0002; }
        .site-more-menu a { display: flex; align-items: center; gap: 1rem; min-height: 4rem; padding: .8rem .65rem; color: #292d2a; font-size: .95rem; font-weight: 500; text-transform: uppercase; }
        .site-more-menu a + a { border-top: 1px solid #e2e5e3; }
        .site-more-menu a:hover, .site-more-menu a:focus-visible { background: #f0f7f2; }
        .site-more-menu img { width: 1.6rem; height: 1.6rem; flex: none; object-fit: contain; }
        .site-header .header-search-trigger input { width: clamp(5rem, 16vw, 15rem); }
        @media (max-width: 1023px) { .site-header-mobile-nav { border-color: #ffffff35; } .site-header-mobile-nav a { font-family: 'Be Vietnam Pro', sans-serif; text-transform: uppercase; } }
        @media (max-width: 400px) { .site-header .header-search-trigger input { display: none; } .site-header .header-search-trigger button { margin-right: 0; } }
        .site-header .header-search-trigger { height: 42px; margin-left: auto; margin-right: .75rem; }
        .site-header .header-search-trigger input { width: clamp(5rem, 12vw, 15rem); font-size: 1rem; }
        .site-header .header-search-trigger button { width: 42px; height: 40px; color: #111; }
        .header-action-icon { width: 30px; height: 30px; flex: none; }
        .header-chat-button, .header-cart-button { position: relative; display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 42px; color: white; }
        .header-cart-count { position: absolute; top: -4px; right: -4px; display: flex; align-items: center; justify-content: center; min-width: 23px; height: 23px; padding: 0 4px; border: 1.5px solid white; border-radius: 50%; background: #111; color: white; font-size: 12px; line-height: 1; }
        .back-to-top { position: fixed; right: 1.5rem; bottom: 5.5rem; z-index: 39; display: grid; place-items: center; width: 3.25rem; height: 3.25rem; border: 1px solid #cbded1; border-radius: 50%; background: #fff; color: #173d32; box-shadow: 0 2px 8px #173d321a; transition: opacity .2s, transform .2s; }
        .back-to-top:hover { transform: translateY(-3px); background: #f0f7f2; }
        .back-to-top[hidden] { display: none; }
        .back-to-top:focus-visible { outline: 2px solid #4a947a; outline-offset: 3px; }
        @media (max-width: 639px) { .back-to-top { right: 1rem; bottom: 5rem; width: 3rem; height: 3rem; } }
        .site-header-actions summary::-webkit-details-marker { display: none; }
        @media (max-width: 639px) { .site-header .header-search-trigger { margin-right: .25rem; } .header-action-icon { width: 25px; height: 25px; } .header-chat-button, .header-cart-button { width: 30px; } }
        @media (max-width: 400px) { .site-header .header-search-trigger { height: 38px; } .site-header .header-search-trigger input { display: none; } .site-header .header-search-trigger button { width: 36px; height: 36px; margin: 0; } }
        .search-overlay[hidden] { display: none; }
        .search-overlay { position: fixed; inset: 0; z-index: 100; background: #0007; }
        .search-overlay-panel { position: relative; width: 100%; height: min(70vh, 760px); overflow-y: auto; background: white; padding: clamp(1.5rem, 4vw, 3.5rem) clamp(1.25rem, 5vw, 5rem) 5rem; }
        .search-overlay-inner { max-width: 1200px; margin: 0 auto; }
        .search-overlay .header-search input { padding: 1rem 1rem 1rem 3rem; font-size: 1rem; }
        .search-overlay .header-search-submit { left: 0; right: auto; height: 3.5rem; }
        .search-overlay .header-search-results { position: static; width: 100%; max-height: none; margin-top: .5rem; box-shadow: none; }
        .search-suggestions { border-top: 1px solid #ddd; margin-top: 2rem; padding-top: 1.5rem; }
        .search-suggestions a { display: inline-block; border: 1px solid #ddd; padding: .65rem 1rem; margin: .75rem .5rem 0 0; }
        .search-close { position: absolute; bottom: 1rem; left: 50%; transform: translateX(-50%); width: 2.5rem; height: 2.5rem; border-radius: 50%; background: #171717; color: white; font-size: 1.75rem; line-height: 1; }
        :is(.rounded, .rounded-sm, .rounded-md, .rounded-lg, .rounded-xl, .rounded-2xl, .rounded-3xl) {
            border-radius: 0 !important;
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
<body class="font-sans antialiased min-h-screen flex flex-col bg-[#F5FAF7] text-stone-800">
    <div class="bg-stone-900 px-4 py-1.5 text-center text-xs font-semibold tracking-wide text-white">Website Demo</div>
    @include('partials.loading-animation')
    @php
        $cart = session('cart', []);
        $cartCount = collect($cart)->sum('quantity');
        $cartTotal = collect($cart)->sum(fn($i) => $i['price'] * $i['quantity']);
    @endphp

    <!-- =====================================================================
         3. THANH THÔNG BÁO ĐẦU TRANG (TOP ANNOUNCEMENT BAR)
         ===================================================================== -->
    <div class="bg-gradient-to-r from-sage-200/80 via-sage-100 to-sage-200/80 text-sage-900 text-xs py-2 px-4 text-center font-medium tracking-wide">
        {{ __('✨ SHINE Beauty — Miễn phí vận chuyển toàn quốc cho đơn từ 900.000₫ — Cam kết 100% Mỹ phẩm Chính hãng ✨') }}
    </div>

    <!-- =====================================================================
         4. THANH ĐIỀU HƯỚNG CHÍNH (HEADER NAVIGATION BAR CHUẨN SEO SEMANTIC)
         - Gồm: Logo thương hiệu, Menu chính, Chuyển đổi ngôn ngữ (VI/EN),
           Nút Hồ sơ hiển thị Tên khách hàng và Nút mở Giỏ hàng nhanh.
         ===================================================================== -->
    <header role="banner" class="site-header sticky top-0 z-40">
        <div class="site-header-inner mx-auto px-3 sm:px-6 lg:px-8">
            <div class="flex items-center h-16 sm:h-20 gap-0">
                <!-- Logo Thương Hiệu -->
                <a href="{{ route('home') }}" class="site-header-logo flex items-center gap-2 sm:gap-3 group min-w-0 flex-shrink-0" aria-label="SHINE Beauty - Trang chủ">
                    <img src="{{ asset('shine-brand-logo.png') }}" alt="SHINE Beauty Logo" width="64" height="64" class="w-10 h-10 sm:w-14 sm:h-14 lg:w-16 lg:h-16 object-cover rounded-full drop-shadow-xs group-hover:scale-105 transition flex-shrink-0">
                    <div class="brand-wordmark">
                        <span class="brand-name">SHINE</span>
                        <span class="brand-beauty">BEAUTY</span>
                    </div>
                </a>

                <!-- Menu Điều Hướng Chính (Desktop Navigation: >= 1024px) -->
                <nav aria-label="Điều hướng chính" class="site-header-nav hidden lg:flex items-center gap-4 xl:gap-6 text-sm font-medium flex-shrink-0 lg:ml-6 xl:ml-8">
                    <a href="{{ route('home') }}" class="whitespace-nowrap" {{ request()->routeIs('home') ? 'aria-current=page' : '' }}>{{ __('Trang Chủ') }}</a>
                    <a href="{{ route('products.index') }}" class="whitespace-nowrap" {{ request()->routeIs('products.*') ? 'aria-current=page' : '' }}>{{ __('Sản Phẩm') }}</a>
                    <a href="{{ route('about') }}" class="whitespace-nowrap" {{ request()->routeIs('about') ? 'aria-current=page' : '' }}>{{ __('Về SHINE') }}</a>
                    <a href="{{ route('offers.index') }}" class="whitespace-nowrap" {{ request()->routeIs('offers.*') ? 'aria-current=page' : '' }}>{{ __('Ưu Đãi') }}</a>
                </nav>

                <div class="header-search-trigger ml-auto">
                    <input type="text" readonly data-open-search aria-label="{{ app()->getLocale() === 'en' ? 'Open product search' : 'Mở tìm kiếm sản phẩm' }}" placeholder="{{ app()->getLocale() === 'en' ? 'Search' : 'Tìm kiếm' }}">
                    <button type="button" data-open-search aria-label="{{ app()->getLocale() === 'en' ? 'Open search' : 'Mở tìm kiếm' }}" class="flex items-center justify-center w-9 h-9">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5" stroke-linecap="round"/></svg>
                    </button>
                </div>

                <!-- Cụm Chức Năng Phải: Ngôn Ngữ (VI/EN) + Hồ Sơ Khách Hàng + Giỏ Hàng + Nút Menu Mobile/Tablet -->
                <div class="site-header-actions flex items-center gap-1.5 sm:gap-2.5 flex-shrink-0">
                    <!-- Bộ chuyển đổi ngôn ngữ VI / EN -->
                    <details class="relative">
                        <summary class="list-none flex items-center justify-center w-9 h-9 cursor-pointer" aria-label="{{ app()->getLocale() === 'en' ? 'Choose language' : 'Chọn ngôn ngữ' }}"><img src="{{ app()->getLocale() === 'en' ? 'https://cdn-icons-png.flaticon.com/512/197/197484.png' : 'https://cdn-icons-png.flaticon.com/512/197/197473.png' }}" class="w-6 h-6 flex-none object-contain" alt=""></summary>
                        <div class="absolute right-0 top-full mt-2 w-40 rounded-xl bg-white border border-sage-200 shadow-lg py-1 z-50">
                            <a href="{{ route('lang.switch', 'vi') }}" lang="vi" class="flex items-center gap-2 px-3 py-2 text-sm text-stone-700 hover:bg-sage-50" {{ app()->getLocale() === 'vi' ? 'aria-current=page' : '' }}><img src="https://cdn-icons-png.flaticon.com/512/197/197473.png" class="w-5 h-5 object-contain" alt=""><span>Tiếng Việt</span></a>
                            <a href="{{ route('lang.switch', 'en') }}" lang="en" class="flex items-center gap-2 px-3 py-2 text-sm text-stone-700 hover:bg-sage-50" {{ app()->getLocale() === 'en' ? 'aria-current=page' : '' }}><img src="https://cdn-icons-png.flaticon.com/512/197/197484.png" class="w-5 h-5 object-contain" alt=""><span>Tiếng Anh</span></a>
                        </div>
                    </details>

                    <!-- Nút Hồ sơ tài khoản khách hàng -->
                    @if(auth()->check() && !auth()->user()->is_admin)
                        <a href="{{ route('customer.account') }}"
                           class="inline-flex items-center gap-1.5 text-xs font-bold text-stone-700 hover:text-sage-600 transition"
                           title="Tài khoản của {{ auth()->user()->name }}">
                            <svg class="header-action-icon" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="16" cy="16" r="14"/><circle cx="16" cy="12" r="5"/><path d="M6.5 26c1.5-5 5-7.5 9.5-7.5s8 2.5 9.5 7.5"/></svg>
                            <span class="hidden sm:inline max-w-[110px] md:max-w-[160px] truncate">{{ auth()->user()->name }}</span>
                        </a>
                    @else
                        <button type="button" onclick="openAuthModal('login')"
                                class="inline-flex items-center gap-1.5 text-xs font-bold text-stone-700 hover:text-sage-600 transition cursor-pointer"
                                title="{{ __('Đăng Nhập') }}">
                            <svg class="header-action-icon" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="16" cy="16" r="14"/><circle cx="16" cy="12" r="5"/><path d="M6.5 26c1.5-5 5-7.5 9.5-7.5s8 2.5 9.5 7.5"/></svg>
                            <span class="hidden sm:inline uppercase">{{ __('Đăng Nhập') }}</span>
                        </button>
                    @endif

                    @if(!request()->is('quan-tri*'))
                    <button type="button" class="header-chat-button" onclick="toggleShineChat()" aria-label="Mở hộp thoại tư vấn">
                        <svg class="header-action-icon" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="16" cy="16" r="14"/><path d="m7 19 6-7 4 3 8-5-6 8-4-3-8 4Z" fill="currentColor" stroke="none"/></svg>
                    </button>
                    @endif
                    <button type="button" onclick="document.getElementById('cart-drawer').classList.remove('hidden')" aria-label="{{ app()->getLocale() === 'en' ? 'Shopping cart' : 'Giỏ hàng' }}" class="header-cart-button">
                        <svg class="header-action-icon" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="M6 12h20l2 16H4L6 12Z"/><path d="M11 13V9a5 5 0 0 1 10 0v4"/></svg>
                        <span class="header-cart-count">{{ $cartCount }}</span>
                    </button>

                    <details class="relative">
                        <summary aria-label="{{ __('Thêm danh mục') }}" class="list-none inline-flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 text-stone-700 cursor-pointer">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>
                        </summary>
                        <nav aria-label="{{ __('Thêm danh mục') }}" class="site-more-menu">
                            <a class="flex items-center gap-2 px-4 py-2 hover:bg-sage-50" href="{{ route('products.index', ['danh-muc' => 'cham-soc-da']) }}"><img src="https://cdn-icons-png.flaticon.com/512/10688/10688534.png" class="w-5 h-5 object-contain" alt="">{{ __('Chăm Sóc Da') }}</a>
                            <a class="flex items-center gap-2 px-4 py-2 hover:bg-sage-50" href="{{ route('blog.index') }}"><img src="https://cdn-icons-png.flaticon.com/512/1187/1187595.png" class="w-5 h-5 object-contain" alt="">{{ __('Blog Làm Đẹp') }}</a>
                            <a class="flex items-center gap-2 px-4 py-2 hover:bg-sage-50" href="{{ route('orders.track') }}"><img src="https://cdn-icons-png.flaticon.com/512/3624/3624080.png" class="w-5 h-5 object-contain" alt="">{{ __('Tra Cứu Đơn Hàng') }}</a>
                            <a class="flex items-center gap-2 px-4 py-2 hover:bg-sage-50" href="{{ route('offers.index') }}"><img src="https://cdn-icons-png.flaticon.com/512/7526/7526142.png" class="w-5 h-5 object-contain" alt="">{{ __('Ưu Đãi') }}</a>
                        </nav>
                    </details>
                </div>
            </div>

            <!-- Thanh Điều Hướng Nhanh Trên Mobile & Tablet (< 1024px) - Cuộn ngang mượt mà -->
            <nav aria-label="Điều hướng nhanh trên thiết bị di động" class="site-header-mobile-nav lg:hidden flex items-center gap-2 overflow-x-auto no-scrollbar py-2 border-t text-xs font-semibold whitespace-nowrap">
                <a href="{{ route('home') }}" class="px-3 py-1.5 rounded-full transition {{ request()->routeIs('home') ? 'bg-sage-500 text-white shadow-2xs' : 'bg-white text-stone-700 border border-sage-100 hover:bg-sage-50' }}">
                    {{ __('Trang Chủ') }}
                </a>
                <a href="{{ route('products.index') }}" class="px-3 py-1.5 rounded-full transition {{ request()->routeIs('products.*') && !request('danh-muc') && !request('category') ? 'bg-sage-500 text-white shadow-2xs' : 'bg-white text-stone-700 border border-sage-100 hover:bg-sage-50' }}">
                    {{ __('Sản Phẩm') }}
                </a>
                <a href="{{ route('about') }}" class="px-3 py-1.5 rounded-full transition {{ request()->routeIs('about') ? 'bg-sage-500 text-white shadow-2xs' : 'bg-white text-stone-700 border border-sage-100 hover:bg-sage-50' }}">
                    {{ __('Về SHINE') }}
                </a>
                <a href="{{ route('offers.index') }}" class="px-3 py-1.5 rounded-full transition {{ request()->routeIs('offers.*') ? 'bg-sage-500 text-white shadow-2xs' : 'bg-white text-stone-700 border border-sage-100 hover:bg-sage-50' }}">
                    {{ __('Ưu Đãi') }}
                </a>
            </nav>
        </div>
    </header>

    <div class="search-overlay" id="search-overlay" role="dialog" aria-modal="true" aria-label="{{ app()->getLocale() === 'en' ? 'Search products' : 'Tìm kiếm sản phẩm' }}" hidden>
      <div class="search-overlay-panel">
        <button type="button" class="search-close" data-close-search aria-label="{{ app()->getLocale() === 'en' ? 'Close search' : 'Đóng tìm kiếm' }}">&times;</button>
        <div class="search-overlay-inner">
            @include('partials.header-search')
            <div class="search-suggestions">
                <strong>{{ app()->getLocale() === 'en' ? 'Suggestions for you' : 'Gợi ý cho bạn' }}</strong><br>
                <a href="{{ route('products.index', ['sap-xep' => 'moi-nhat']) }}">{{ app()->getLocale() === 'en' ? 'New arrivals' : 'Hàng mới' }}</a>
                <a href="{{ route('products.index', ['danh-muc' => 'cham-soc-da']) }}">{{ app()->getLocale() === 'en' ? 'Skincare' : 'Chăm sóc da' }}</a>
                <a href="{{ route('products.index', ['tim-kiem' => 'serum']) }}">Serum</a>
                <a href="{{ route('offers.index') }}">{{ app()->getLocale() === 'en' ? 'Offers' : 'Ưu đãi' }}</a>
            </div>
        </div>
      </div>
    </div>

    <!-- =====================================================================
         5. THÔNG BÁO HỆ THỐNG (FLASH NOTIFICATIONS)
         ===================================================================== -->
    @if(session('success'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4" role="status">
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-5 py-3.5 rounded-2xl text-sm font-medium flex items-center justify-between shadow-sm">
                <span>✓ {{ session('success') }}</span>
                <a href="{{ route('checkout.index') }}" class="text-xs font-bold text-sage-600 hover:underline ml-4">Xem giỏ hàng & Thanh toán →</a>
            </div>
        </div>
    @endif

    @if(session('warning'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4" role="status">
            <div class="bg-amber-50 border border-amber-300 text-amber-900 px-5 py-3.5 rounded-2xl text-sm font-medium flex items-center justify-between shadow-sm">
                <span>⏳ {{ session('warning') }}</span>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4" role="alert">
            <div class="bg-red-50 border border-red-200 text-red-700 px-5 py-3.5 rounded-2xl text-sm font-medium">
                ⚠ {{ session('error') }}
            </div>
        </div>
    @endif

    <!-- =====================================================================
         6. NỘI DUNG CHÍNH CỦA TRANG (MAIN CONTENT LANDMARK CHUẨN SEO)
         ===================================================================== -->
    <main id="main-content" role="main" class="flex-1">
        @yield('content')
    </main>

    <!-- =====================================================================
         7. NGĂN KÉO GIỎ HÀNG TRƯỢT NGANG (SLIDE-OVER CART DRAWER)
         - Cho phép tăng (+) / giảm (−) số lượng từng sản phẩm ngay trong giỏ.
         - Thanh tiến trình ưu đãi miễn phí vận chuyển dùng màu Terracotta nổi bật
           khi đơn hàng chưa đạt 900.000₫.
         ===================================================================== -->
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

    <!-- Auth Popup / Modal (Login & Sign Up) -->
    @if(!auth()->check() || auth()->user()->is_admin)
        @php
            $initialAuthTab = old('auth_tab', session('open_auth_modal', request('auth', 'login')));
            if (!in_array($initialAuthTab, ['login', 'register'], true)) {
                $initialAuthTab = 'login';
            }
            $hasAuthErrors = $errors->hasAny(['login', 'password', 'name', 'username', 'email', 'phone', 'address']);
            $shouldAutoOpenAuthModal = $hasAuthErrors || session()->has('open_auth_modal') || in_array(request('auth'), ['login', 'register'], true);
        @endphp
        <div id="auth-modal" class="fixed inset-0 z-50 {{ $shouldAutoOpenAuthModal ? 'flex' : 'hidden' }} items-center justify-center p-4 sm:p-6 overflow-y-auto">
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-stone-900/50 backdrop-blur-xs transition-opacity" onclick="closeAuthModal()"></div>

            <!-- Modal Box -->
            <div class="relative w-full max-w-lg bg-white rounded-3xl border border-sage-100 shadow-2xl overflow-hidden z-10 my-auto">
                <!-- Modal Header Banner -->
                <div class="bg-gradient-to-r from-sage-500 to-sage-600 px-6 py-5 text-white flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-white/95 p-1.5 shadow-sm flex items-center justify-center flex-shrink-0">
                            <img src="{{ asset('logo.png') }}?v=4" alt="SHINE Beauty Logo" width="40" height="40" class="w-10 h-10 object-contain">
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-widest text-sage-100 block">Thành Viên SHINE Beauty</span>
                            <h2 id="auth-modal-title" class="font-serif text-xl font-bold">
                                {{ $initialAuthTab === 'register' ? 'Đăng Ký Tài Khoản Mới' : 'Đăng Nhập Khách Hàng' }}
                            </h2>
                        </div>
                    </div>
                    <button type="button" onclick="closeAuthModal()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center font-bold transition cursor-pointer" aria-label="Đóng">
                        ✕
                    </button>
                </div>

                <!-- Tab Switcher (Login / Sign Up) -->
                <div class="px-6 pt-5">
                    <div class="grid grid-cols-2 p-1 bg-sage-50/80 rounded-2xl border border-sage-100 text-xs font-bold">
                        <button type="button" id="auth-tab-btn-login" onclick="switchAuthTab('login')"
                            class="py-2.5 rounded-xl transition cursor-pointer {{ $initialAuthTab === 'login' ? 'bg-sage-500 text-white shadow-xs' : 'text-stone-600 hover:text-sage-600' }}">
                            🔑 Đăng Nhập
                        </button>
                        <button type="button" id="auth-tab-btn-register" onclick="switchAuthTab('register')"
                            class="py-2.5 rounded-xl transition cursor-pointer {{ $initialAuthTab === 'register' ? 'bg-sage-500 text-white shadow-xs' : 'text-stone-600 hover:text-sage-600' }}">
                            ✨ Đăng Ký Mới
                        </button>
                    </div>
                </div>

                <!-- Modal Body -->
                <div class="p-6 max-h-[82vh] overflow-y-auto">
                    @if($hasAuthErrors)
                        <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-2xl text-xs font-medium">
                            ⚠ {{ $errors->first() }}
                        </div>
                    @endif

                    <!-- Equal-size Grid Stack for Login & Register -->
                    <div class="grid grid-cols-1">
                        <!-- TAB 1: LOGIN FORM -->
                        <div id="auth-panel-login" class="col-start-1 row-start-1 flex flex-col justify-between h-full transition-opacity duration-150 {{ $initialAuthTab === 'login' ? 'opacity-100 visible pointer-events-auto z-10' : 'opacity-0 invisible pointer-events-none z-0' }}">
                            <div class="space-y-4">
                                <p class="text-xs text-stone-500">
                                    Đăng nhập bằng <strong>Tên đăng nhập</strong> hoặc <strong>Email</strong> để xem đơn hàng, giỏ hàng đã lưu và kho voucher ưu đãi.
                                </p>

                                <form id="auth-form-login" action="{{ route('customer.login.submit') }}" method="POST" class="space-y-3.5 text-xs">
                                    @csrf
                                    <input type="hidden" name="auth_tab" value="login">

                                    <div>
                                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-600 mb-1">
                                            Tên đăng nhập hoặc Email *
                                        </label>
                                        <input type="text" id="modal-cust-login" name="login" required value="{{ old('login') }}"
                                            placeholder="Nhập tên đăng nhập hoặc email của bạn"
                                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-sage-200 bg-[#F5FAF7] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sage-400">
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-600 mb-1">
                                            Mật khẩu *
                                        </label>
                                        <input type="password" id="modal-cust-password" name="password" required
                                            placeholder="••••••••••••"
                                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-sage-200 bg-[#F5FAF7] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sage-400">
                                    </div>

                                    <div class="flex items-center justify-between text-xs text-stone-500 pt-0.5">
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" name="remember" checked class="rounded accent-sage-500">
                                            <span>Tự động lưu giỏ hàng & phiên đăng nhập</span>
                                        </label>
                                        <a href="{{ route('customer.password.request') }}" class="text-sage-500 hover:text-sage-600 hover:underline font-semibold">
                                            Quên Mật Khẩu?
                                        </a>
                                    </div>

                                    <!-- Member Perks Box to balance visual density with Register form -->
                                    <div class="rounded-2xl bg-sage-50/70 border border-sage-100 p-3.5 space-y-1.5 text-xs text-stone-600">
                                        <p class="font-bold text-sage-600 text-[11px] uppercase tracking-wider">✦ Quyền lợi thành viên Shine</p>
                                        <p class="text-[11px] leading-relaxed">- Giỏ hàng thông minh: Tự động lưu trữ và khôi phục giỏ hàng khi đăng nhập lại.</p>
                                        <p class="text-[11px] leading-relaxed">- Ưu đãi độc quyền: Nhanh chóng áp dụng các mã giảm giá dành riêng cho thành viên như LUMINA20, FLASHSALE30.</p>
                                    </div>
                                </form>
                            </div>

                            <div class="space-y-3.5 pt-3">
                                <button type="submit" form="auth-form-login" class="w-full bg-sage-500 hover:bg-sage-600 text-white font-semibold py-3.5 rounded-2xl shadow-md shadow-sage-200 transition text-sm cursor-pointer">
                                    Đăng Nhập Vào Tài Khoản Khách Hàng →
                                </button>

                                <div class="pt-3 border-t border-sage-100 flex items-center justify-between text-xs text-stone-500">
                                    <span>Chưa có tài khoản thành viên?</span>
                                    <button type="button" onclick="switchAuthTab('register')" class="font-bold text-sage-600 hover:underline cursor-pointer">
                                        Đăng ký tài khoản mới →
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: REGISTER (SIGN UP) FORM -->
                        <div id="auth-panel-register" class="col-start-1 row-start-1 flex flex-col justify-between h-full transition-opacity duration-150 {{ $initialAuthTab === 'register' ? 'opacity-100 visible pointer-events-auto z-10' : 'opacity-0 invisible pointer-events-none z-0' }}">
                            <div class="space-y-4">
                                <p class="text-xs text-stone-500">
                                    Tạo tài khoản miễn phí để lưu giỏ hàng tự động, theo dõi vận chuyển và nhận ngay mã giảm giá thành viên mới.
                                </p>

                                <form id="auth-form-register" action="{{ route('customer.register') }}" method="POST" class="space-y-3.5 text-xs">
                                    @csrf
                                    <input type="hidden" name="auth_tab" value="register">

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-600 mb-1">Họ và tên *</label>
                                            <input type="text" name="name" required value="{{ old('name') }}" placeholder="Họ và tên *"
                                                class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-sage-200 bg-[#F5FAF7] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sage-400">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-600 mb-1">Tên đăng nhập *</label>
                                            <input type="text" name="username" required value="{{ old('username') }}" placeholder="Tên đăng nhập *"
                                                class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-sage-200 bg-[#F5FAF7] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sage-400">
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-600 mb-1">Email *</label>
                                            <input type="email" name="email" required value="{{ old('email') }}" placeholder="Email *"
                                                class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-sage-200 bg-[#F5FAF7] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sage-400">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-600 mb-1">Số điện thoại *</label>
                                            <div class="flex gap-1.5">
                                                <input type="text" id="reg-phone-input" name="phone" required value="{{ old('phone') }}" placeholder="Số điện thoại *"
                                                    class="flex-1 min-w-0 px-3 py-2.5 text-sm rounded-xl border border-sage-200 bg-[#F5FAF7] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sage-400">
                                                <button type="button" id="btn-send-reg-otp" onclick="sendRegistrationOtp()"
                                                    class="px-3 py-2 rounded-xl bg-stone-900 hover:bg-sage-600 text-white font-bold text-[11px] whitespace-nowrap transition cursor-pointer">
                                                    📲 Gửi OTP
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Khung nhập và xác thực OTP số điện thoại (3 phút, tối đa 5 lần thử) -->
                                    <div id="reg-otp-box" class="hidden p-3 rounded-xl border border-sage-200 bg-sage-50/70 space-y-2">
                                        <div class="flex items-center justify-between gap-2">
                                            <span id="reg-otp-status-msg" class="text-[11px] font-semibold text-sage-800">
                                                Nhập mã OTP 6 số (hiệu lực 3 phút):
                                            </span>
                                            <span id="reg-otp-verified-badge" class="hidden text-[11px] font-bold bg-emerald-600 text-white px-2.5 py-0.5 rounded-full">
                                                ✓ Đã xác thực OTP
                                            </span>
                                        </div>
                                        <div class="flex gap-2">
                                            <input type="text" id="reg-otp-code-input" maxlength="6" placeholder="Nhập 6 chữ số OTP..."
                                                class="flex-1 px-3 py-2 text-xs font-mono font-bold tracking-widest rounded-lg border border-sage-300 bg-white focus:outline-none">
                                            <button type="button" id="btn-verify-reg-otp" onclick="verifyRegistrationOtp()"
                                                class="px-3.5 py-2 rounded-lg bg-sage-600 hover:bg-sage-700 text-white font-bold text-xs transition cursor-pointer">
                                                Xác thực OTP
                                            </button>
                                        </div>
                                        <input type="hidden" name="verification_token" id="reg-otp-verification-token" value="">
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-600 mb-1">Địa chỉ nhận hàng</label>
                                        <input type="text" name="address" value="{{ old('address') }}" placeholder="Địa chỉ nhận hàng mặc định"
                                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-sage-200 bg-[#F5FAF7] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sage-400">
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-stone-600 mb-1">Mật khẩu *</label>
                                        <input type="password" name="password" required placeholder="Mật khẩu (tối thiểu 6 ký tự) *"
                                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-sage-200 bg-[#F5FAF7] focus:bg-white focus:outline-none focus:ring-2 focus:ring-sage-400">
                                    </div>
                                </form>
                            </div>

                            <div class="space-y-3.5 pt-3">
                                <button type="submit" form="auth-form-register" class="w-full bg-sage-500 hover:bg-sage-600 text-white font-semibold py-3.5 rounded-2xl shadow-md shadow-sage-200 transition text-sm cursor-pointer">
                                    Tạo Tài Khoản Khách Hàng Mới →
                                </button>

                                <div class="pt-3 border-t border-sage-100 flex items-center justify-between text-xs text-stone-500">
                                    <span>Đã có tài khoản thành viên?</span>
                                    <button type="button" onclick="switchAuthTab('login')" class="font-bold text-sage-600 hover:underline cursor-pointer">
                                        ← Quay lại Đăng nhập
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            function openAuthModal(tab = 'login') {
                const modal = document.getElementById('auth-modal');
                if (!modal) return;
                switchAuthTab(tab);
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }

            function closeAuthModal() {
                const modal = document.getElementById('auth-modal');
                if (!modal) return;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.style.overflow = '';
            }

            let regOtpCooldownInterval = null;
            async function sendRegistrationOtp() {
                const phoneInput = document.getElementById('reg-phone-input');
                const btnSend = document.getElementById('btn-send-reg-otp');
                const otpBox = document.getElementById('reg-otp-box');
                const statusMsg = document.getElementById('reg-otp-status-msg');
                const otpInput = document.getElementById('reg-otp-code-input');
                if (!phoneInput || !phoneInput.value.trim()) {
                    alert('Vui lòng nhập số điện thoại trước khi yêu cầu gửi mã OTP.');
                    return;
                }

                btnSend.disabled = true;
                try {
                    const res = await fetch('/api/auth/otp/send', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ phone: phoneInput.value.trim() })
                    });
                    const data = await res.json();
                    if (otpBox) otpBox.classList.remove('hidden');

                    if (!res.ok || !data.ok) {
                        if (statusMsg) {
                            statusMsg.textContent = '⚠ ' + (data.message || 'Không thể gửi mã OTP.');
                            statusMsg.className = 'text-[11px] font-semibold text-red-600';
                        }
                        if (data.retry_after) {
                            startRegOtpCooldown(btnSend, parseInt(data.retry_after, 10));
                        } else {
                            btnSend.disabled = false;
                        }
                        return;
                    }

                    let msg = '✓ ' + data.message;
                    if (data.dev_otp_preview) {
                        msg += ' (Mã test Dev: ' + data.dev_otp_preview + ')';
                        if (otpInput) otpInput.value = data.dev_otp_preview;
                    }
                    if (statusMsg) {
                        statusMsg.textContent = msg;
                        statusMsg.className = 'text-[11px] font-semibold text-sage-800';
                    }
                    startRegOtpCooldown(btnSend, parseInt(data.cooldown_seconds || 60, 10));
                } catch (e) {
                    btnSend.disabled = false;
                    alert('Lỗi kết nối khi gửi mã OTP.');
                }
            }

            function startRegOtpCooldown(btn, seconds) {
                if (regOtpCooldownInterval) clearInterval(regOtpCooldownInterval);
                let remaining = seconds;
                btn.disabled = true;
                btn.textContent = 'Đợi ' + remaining + 's';
                regOtpCooldownInterval = setInterval(() => {
                    remaining--;
                    if (remaining <= 0) {
                        clearInterval(regOtpCooldownInterval);
                        btn.disabled = false;
                        btn.textContent = '📲 Gửi lại OTP';
                    } else {
                        btn.textContent = 'Đợi ' + remaining + 's';
                    }
                }, 1000);
            }

            async function verifyRegistrationOtp() {
                const phoneInput = document.getElementById('reg-phone-input');
                const otpInput = document.getElementById('reg-otp-code-input');
                const statusMsg = document.getElementById('reg-otp-status-msg');
                const verifiedBadge = document.getElementById('reg-otp-verified-badge');
                const tokenInput = document.getElementById('reg-otp-verification-token');

                if (!phoneInput || !otpInput || !otpInput.value.trim()) {
                    alert('Vui lòng nhập mã OTP 6 chữ số.');
                    return;
                }

                try {
                    const res = await fetch('/api/auth/otp/verify', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({
                            phone: phoneInput.value.trim(),
                            otp: otpInput.value.trim()
                        })
                    });
                    const data = await res.json();
                    if (!res.ok || !data.ok) {
                        if (statusMsg) {
                            statusMsg.textContent = '⚠ ' + (data.message || 'Mã OTP không chính xác.');
                            statusMsg.className = 'text-[11px] font-semibold text-red-600';
                        }
                        return;
                    }
                    if (statusMsg) {
                        statusMsg.textContent = '✓ ' + data.message;
                        statusMsg.className = 'text-[11px] font-semibold text-emerald-700';
                    }
                    if (verifiedBadge) verifiedBadge.classList.remove('hidden');
                    if (tokenInput && data.verification_token) {
                        tokenInput.value = data.verification_token;
                    }
                } catch (e) {
                    alert('Lỗi kết nối khi xác thực mã OTP.');
                }
            }

            function switchAuthTab(tab) {
                const loginPanel = document.getElementById('auth-panel-login');
                const registerPanel = document.getElementById('auth-panel-register');
                const loginBtn = document.getElementById('auth-tab-btn-login');
                const registerBtn = document.getElementById('auth-tab-btn-register');
                const modalTitle = document.getElementById('auth-modal-title');
                const isEn = document.documentElement.lang === 'en';

                if (!loginPanel || !registerPanel) return;

                const activePanelClasses = 'col-start-1 row-start-1 flex flex-col justify-between h-full transition-opacity duration-150 opacity-100 visible pointer-events-auto z-10';
                const inactivePanelClasses = 'col-start-1 row-start-1 flex flex-col justify-between h-full transition-opacity duration-150 opacity-0 invisible pointer-events-none z-0';

                if (tab === 'register') {
                    loginPanel.className = inactivePanelClasses;
                    registerPanel.className = activePanelClasses;
                    registerBtn.className = 'py-2.5 rounded-xl transition cursor-pointer bg-sage-500 text-white shadow-xs';
                    loginBtn.className = 'py-2.5 rounded-xl transition cursor-pointer text-stone-600 hover:text-sage-600';
                    if (modalTitle) {
                        modalTitle.textContent = isEn ? 'Create New Account' : 'Đăng Ký Tài Khoản Mới';
                    }
                } else {
                    registerPanel.className = inactivePanelClasses;
                    loginPanel.className = activePanelClasses;
                    loginBtn.className = 'py-2.5 rounded-xl transition cursor-pointer bg-sage-500 text-white shadow-xs';
                    registerBtn.className = 'py-2.5 rounded-xl transition cursor-pointer text-stone-600 hover:text-sage-600';
                    if (modalTitle) {
                        modalTitle.textContent = isEn ? 'Customer Login' : 'Đăng Nhập Khách Hàng';
                    }
                }
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeAuthModal();
                }
            });
        </script>
    @endif

    <!-- Footer -->
    <footer class="bg-stone-900 text-stone-300 mt-20 border-t border-sage-200/20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 grid grid-cols-1 md:grid-cols-4 gap-10">
            <div class="space-y-3">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('shine-brand-logo.png') }}" alt="SHINE Beauty Logo" class="w-14 h-14 object-cover rounded-full drop-shadow-sm">
                    <span class="brand-wordmark">
                        <span class="brand-name">SHINE</span><span class="brand-beauty">BEAUTY</span>
                    </span>
                </div>
                <p class="text-xs text-stone-400 leading-relaxed">
                    Hệ thống phân phối mỹ phẩm cao cấp & chăm sóc da chuẩn khoa học chính hãng từ Pháp, Hàn Quốc và Nhật Bản.
                </p>
            </div>
            <div>
                <h4 class="text-xs font-bold uppercase tracking-widest text-sage-400 mb-3">Danh Mục Làm Đẹp</h4>
                <ul class="space-y-2 text-xs text-stone-400">
                    <li><a href="{{ route('products.index', ['danh-muc' => 'cham-soc-da']) }}" class="hover:text-white">Chăm sóc da chuyên sâu</a></li>
                    <li><a href="{{ route('products.index', ['danh-muc' => 'trang-diem']) }}" class="hover:text-white">Trang điểm cao cấp</a></li>
                    <li><a href="{{ route('products.index', ['danh-muc' => 'cham-soc-co-the']) }}" class="hover:text-white">Chăm sóc cơ thể</a></li>
                    <li><a href="{{ route('products.index', ['danh-muc' => 'nuoc-hoa']) }}" class="hover:text-white">Nước hoa chính hãng</a></li>
                    <li><a href="{{ route('blog.index') }}" class="hover:text-white">Blog mỹ phẩm &amp; chăm sóc da</a></li>
                    <li><a href="{{ route('about') }}" class="hover:text-white">Về Chúng Tôi</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-xs font-bold uppercase tracking-widest text-sage-400 mb-3">Theo Loại Da</h4>
                <ul class="space-y-2 text-xs text-stone-400">
                    <li><a href="{{ route('products.index', ['loai-da' => 'Da dầu']) }}" class="hover:text-white">Da dầu & Lỗ chân lông to</a></li>
                    <li><a href="{{ route('products.index', ['loai-da' => 'Da khô']) }}" class="hover:text-white">Da khô & Thiếu ẩm</a></li>
                    <li><a href="{{ route('products.index', ['loai-da' => 'Da nhạy cảm']) }}" class="hover:text-white">Da nhạy cảm & Phục hồi B5</a></li>
                    <li><a href="{{ route('products.index', ['loai-da' => 'Mọi loại da']) }}" class="hover:text-white">Mọi loại da</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-xs font-bold uppercase tracking-widest text-sage-400 mb-3">Liên Hệ & Hỗ Trợ</h4>
                <p class="text-xs text-stone-400 leading-relaxed">
                    Hotline tư vấn da liễu: 1900 6868<br>
                    Cửa Hàng: Đường Phạm Văn Chiêu, Phường Thông Tây Hội, TP Hồ Chí Minh<br>
                    Chúng tôi cam kết cung cấp sản phẩm chính hãng 100%, đi kèm tem phụ tiếng Việt theo đúng quy định.
                </p>
            </div>
        </div>
    </footer>

    <div id="wishlist-toast" class="fixed bottom-5 right-5 z-50 hidden bg-stone-900 text-white text-xs font-medium px-4 py-3 rounded-2xl shadow-xl border border-stone-700 flex items-center gap-2.5 transition-all duration-300">
        <span id="wishlist-toast-text"></span>
        <a href="{{ route('customer.wishlist') }}" class="text-red-400 hover:underline font-bold ml-2 flex-shrink-0">Xem Yêu Thích →</a>
    </div>

    <script>
        const IS_CUSTOMER_LOGGED_IN = {{ auth()->check() ? 'true' : 'false' }};
        let wishlistToastTimeout = null;

        function showWishlistToast(message) {
            const toast = document.getElementById('wishlist-toast');
            const textEl = document.getElementById('wishlist-toast-text');
            if (!toast || !textEl) return;
            textEl.textContent = message;
            toast.classList.remove('hidden');
            if (wishlistToastTimeout) clearTimeout(wishlistToastTimeout);
            wishlistToastTimeout = setTimeout(() => {
                toast.classList.add('hidden');
            }, 3200);
        }

        async function toggleWishlistProduct(productId, btn) {
            if (!IS_CUSTOMER_LOGGED_IN) {
                if (typeof openAuthModal === 'function') {
                    openAuthModal('login');
                } else {
                    window.location.href = "{{ route('customer.login') }}";
                }
                return;
            }

            try {
                const res = await fetch("{{ route('wishlist.toggle') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ product_id: productId })
                });

                if (res.status === 401) {
                    if (typeof openAuthModal === 'function') {
                        openAuthModal('login');
                    } else {
                        window.location.href = "{{ route('customer.login') }}";
                    }
                    return;
                }

                const data = await res.json();
                if (data.status !== 'ok') return;

                const isFav = Boolean(data.favorited);

                // Cập nhật toàn bộ nút trái tim của sản phẩm này trên trang
                document.querySelectorAll(`[data-wishlist-btn="${productId}"]`).forEach(el => {
                    el.setAttribute('data-favorited', isFav ? '1' : '0');
                    el.title = isFav ? 'Bỏ yêu thích sản phẩm này' : 'Thêm vào danh mục Yêu Thích';

                    const activeClasses = ['opacity-100', 'bg-red-50', 'text-red-500', 'border-red-300', 'shadow-md', 'shadow-red-200/80', 'ring-2', 'ring-red-400/50', 'scale-105'];
                    const inactiveClasses = ['opacity-40', 'hover:opacity-95', 'bg-white/80', 'bg-white', 'text-stone-400', 'hover:text-red-500', 'border-stone-200/80', 'border-stone-200'];

                    if (isFav) {
                        el.classList.remove(...inactiveClasses);
                        el.classList.add(...activeClasses);
                    } else {
                        el.classList.remove(...activeClasses);
                        el.classList.add('opacity-40', 'hover:opacity-95', 'bg-white/80', 'text-stone-400', 'hover:text-red-500', 'border-stone-200/80');
                    }

                    const svg = el.querySelector('svg');
                    if (svg) {
                        svg.setAttribute('fill', isFav ? 'currentColor' : 'none');
                    }
                });

                // Nếu đang ở trang Danh mục Yêu Thích và bỏ yêu thích thì ẩn thẻ sản phẩm
                if (!isFav) {
                    const wishlistItemCard = document.getElementById(`wishlist-item-card-${productId}`);
                    if (wishlistItemCard) {
                        wishlistItemCard.remove();
                    }
                }

                // Cập nhật bộ đếm số lượng Yêu Thích
                document.querySelectorAll('[data-wishlist-count]').forEach(badge => {
                    badge.textContent = data.count;
                });

                showWishlistToast(data.message);
            } catch (e) {
                console.error(e);
            }
        }
    </script>

    <script>
        const searchOverlay = document.getElementById('search-overlay');
        let searchTrigger = null;
        const closeSearch = () => {
            searchOverlay.hidden = true;
            document.body.style.overflow = '';
            if (searchTrigger) searchTrigger.focus();
        };
        document.querySelectorAll('[data-open-search]').forEach((button) => button.addEventListener('click', () => {
            searchTrigger = button;
            searchOverlay.hidden = false;
            document.body.style.overflow = 'hidden';
            searchOverlay.querySelector('input').focus();
        }));
        searchOverlay.querySelector('[data-close-search]').addEventListener('click', closeSearch);
        searchOverlay.addEventListener('click', (event) => { if (event.target === searchOverlay) closeSearch(); });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !searchOverlay.hidden) closeSearch(); });
        document.querySelectorAll('[data-header-search]').forEach((form) => {
            const input = form.querySelector('input');
            const results = form.querySelector('[data-search-results]');
            const isEnglish = document.documentElement.lang === 'en';
            let timer, controller, sequence = 0;
            const close = () => { results.hidden = true; input.setAttribute('aria-expanded', 'false'); };
            const showMessage = (message) => {
                results.replaceChildren();
                const item = document.createElement('p');
                item.textContent = message;
                results.append(item);
                results.hidden = false;
                input.setAttribute('aria-expanded', 'true');
            };
            input.addEventListener('input', () => {
                clearTimeout(timer);
                if (controller) controller.abort();
                const current = ++sequence;
                const query = input.value.trim();
                if (query.length < 2) { close(); return; }
                timer = setTimeout(async () => {
                    controller = new AbortController();
                    showMessage(isEnglish ? 'Searching…' : 'Đang tìm kiếm…');
                    try {
                        const url = new URL(form.action);
                        url.searchParams.set('tim-kiem', query);
                        const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal });
                        if (!response.ok) throw new Error('Search failed');
                        const data = await response.json();
                        if (current !== sequence) return;
                        results.replaceChildren();
                        if (!data.data.length) { showMessage(isEnglish ? 'No products found.' : 'Không tìm thấy sản phẩm.'); return; }
                        data.data.slice(0, 6).forEach((product) => {
                            const link = document.createElement('a');
                            link.href = product.url;
                            link.className = 'search-result-product';
                            const image = document.createElement('img');
                            image.src = product.image || @json(\App\Models\Product::FALLBACK_IMAGE);
                            image.alt = '';
                            image.loading = 'lazy';
                            image.addEventListener('error', () => { image.src = @json(\App\Models\Product::FALLBACK_IMAGE); }, { once: true });
                            const details = document.createElement('span');
                            const name = document.createElement('span');
                            name.textContent = product.name;
                            const price = document.createElement('small');
                            price.textContent = new Intl.NumberFormat('vi-VN').format(product.sale_price ?? product.price) + ' ₫';
                            details.append(name, price);
                            link.append(image, details);
                            results.append(link);
                        });
                        const all = document.createElement('a');
                        all.href = url.toString();
                        all.textContent = isEnglish ? 'View all results →' : 'Xem tất cả kết quả →';
                        results.append(all);
                        results.hidden = false;
                        input.setAttribute('aria-expanded', 'true');
                    } catch (error) {
                        if (error.name !== 'AbortError' && current === sequence) showMessage(isEnglish ? 'Search unavailable. Press Enter to search.' : 'Không tải được gợi ý. Nhấn Enter để tìm kiếm.');
                    }
                }, 300);
            });
            input.addEventListener('keydown', (event) => { if (event.key === 'Escape') close(); });
            document.addEventListener('click', (event) => { if (!form.contains(event.target)) close(); });
        });
    </script>
    <button type="button" id="back-to-top" class="back-to-top" aria-label="Trở về đầu trang" hidden>
        <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 15 6-6 6 6"/></svg>
    </button>
    <script>
        (() => {
            const button = document.getElementById('back-to-top');
            const update = () => { button.hidden = window.scrollY < 300; };
            window.addEventListener('scroll', update, { passive: true });
            button.addEventListener('click', () => window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }));
            update();
        })();
    </script>
    @include('partials.chat-widget')
    @include('partials.confirm-modal')
    @include('partials.i18n-en')
</body>
</html>
