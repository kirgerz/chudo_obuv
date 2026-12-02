@php
    $cartCount = array_sum(session('cart', []));
@endphp
<header class="top-header">
    <a href="{{ route('catalog') }}" class="header-brand">
        <img src="{{ asset('images/logo.png') }}" alt="Логотип Чудо Обувь" class="brand-logo">
        <span>Чудо Обувь</span>
    </a>

    <nav class="header-nav">
        <a href="{{ route('catalog') }}" class="nav-link {{ request()->routeIs('catalog') ? 'active' : '' }}">
            Каталог
        </a>

        @auth
            <a href="{{ route('cart') }}" class="nav-link {{ request()->routeIs('cart') ? 'active' : '' }}">
                Корзина
                @if ($cartCount > 0)
                    <span class="badge-count">{{ $cartCount }}</span>
                @endif
            </a>

            @if (auth()->user()->hasRole('Менеджер', 'Администратор'))
                <a href="{{ route('orders.index') }}" class="nav-link {{ request()->routeIs('orders.*') ? 'active' : '' }}">
                    Заказы
                </a>
            @endif

            <a href="{{ route('profile') }}" class="user-chip" title="Личный профиль">
                <strong>{{ auth()->user()->fullName() }}</strong>
                <span class="user-role">{{ auth()->user()->role?->name }}</span>
            </a>

            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm">Выход</button>
            </form>
        @else
            <a href="{{ route('login') }}" class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}">Вход</a>
            <a href="{{ route('register') }}" class="nav-link {{ request()->routeIs('register') ? 'active' : '' }}">Регистрация</a>
        @endauth
    </nav>
</header>
