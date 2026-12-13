<form action="{{ route('products.index') }}" method="GET" class="header-search" role="search" data-header-search>
    <input type="search" name="tim-kiem" maxlength="100" autocomplete="off"
           placeholder="{{ app()->getLocale() === 'en' ? 'Search products' : 'Tìm sản phẩm' }}"
           aria-label="{{ app()->getLocale() === 'en' ? 'Search products' : 'Tìm sản phẩm' }}"
           aria-expanded="false" aria-autocomplete="list">
    <button type="submit" class="header-search-submit" aria-label="{{ app()->getLocale() === 'en' ? 'Search' : 'Tìm kiếm' }}">
        <img src="https://cdn-icons-png.flaticon.com/512/711/711319.png" alt="" width="18" height="18">
    </button>
    <div class="header-search-results" data-search-results aria-live="polite" hidden></div>
</form>
