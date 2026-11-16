<div class="app-shell" x-data="{ menuOpen: false }" @keydown.escape.window="menuOpen = false">
    <aside class="sidebar" :class="{ 'sidebar--open': menuOpen }" id="main-navigation" aria-label="Điều hướng chính">
        <a class="brand sidebar-brand" href="{{ route('home') }}"><span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span><span></span></span><span>Kho gạch</span></a>
        <p class="sidebar-label">Cửa hàng</p>
        <nav>
            <a class="nav-link {{ request()->routeIs('home') ? 'nav-link--active' : '' }}" href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 10.5 12 3l9 7.5M5.5 9v11h13V9M9.5 20v-6h5v6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Tổng quan
            </a>
            <a class="nav-link {{ request()->routeIs('catalog.*') ? 'nav-link--active' : '' }}" href="{{ route('catalog.products.index') }}">Sản phẩm</a>
            <a class="nav-link {{ request()->routeIs('inventory.suppliers.*') ? 'nav-link--active' : '' }}" href="{{ route('inventory.suppliers.index') }}">Nhà cung cấp</a>
            <a class="nav-link {{ request()->routeIs('inventory.receipts.*') ? 'nav-link--active' : '' }}" href="{{ route('inventory.receipts.index') }}">Phiếu nhập</a>
            <a class="nav-link {{ request()->routeIs('inventory.stock.*') ? 'nav-link--active' : '' }}" href="{{ route('inventory.stock.index') }}">Tồn kho</a>
            @can('manage-store')<a class="nav-link {{ request()->routeIs('inventory.adjustments.*') ? 'nav-link--active' : '' }}" href="{{ route('inventory.adjustments.index') }}">Điều chỉnh kho</a>@endcan
        </nav>
        <p class="sidebar-footer">Quản lý cửa hàng gạch men</p>
    </aside>
    <div class="app-main">
        <header class="topbar">
            <button class="menu-toggle" type="button" @click="menuOpen = !menuOpen" :aria-expanded="menuOpen.toString()" aria-controls="main-navigation">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round"/></svg>
                <span>Menu</span>
            </button>
            <span class="topbar-title">Cửa hàng</span>
            <div class="topbar-account">
                <span class="account-name">{{ request()->user()->name }}</span>
                <form method="post" action="{{ route('logout') }}">@csrf<x-button type="submit" variant="secondary">Đăng xuất</x-button></form>
            </div>
        </header>
        <main class="content-area">{{ $slot }}</main>
    </div>
</div>
