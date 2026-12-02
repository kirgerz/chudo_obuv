<x-layout title="Каталог обуви">
    <div class="page-header">
        <div class="page-title-wrap">
            <img src="{{ asset('images/logo.png') }}" alt="Логотип Чудо Обувь" class="hero-logo">
            <div>
                <h1>Каталог обуви «Чудо Обувь»</h1>
                <p class="page-subtitle">
                    Найдено моделей: {{ $products->count() }}.
                    Товары с общим остатком 3 и менее пар выделены цветом.
                </p>
            </div>
        </div>
        @auth
            <a href="{{ route('cart') }}" class="btn btn-primary">
                Перейти к заказу ({{ $cartCount }})
            </a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary">Войти для оформления заказа</a>
        @endauth
    </div>

    @auth
        <form method="GET" action="{{ route('catalog') }}" class="filters-bar">
            <div class="filters-grid">
                <div class="form-group" style="margin-bottom:0;">
                    <label for="search">Поиск</label>
                    <input id="search" type="text" name="search" value="{{ request('search') }}" placeholder="Название, бренд, состав...">
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="category_id">Категория</label>
                    <select id="category_id" name="category_id">
                        <option value="">Все категории</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((int) request('category_id') === $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="subcategory_id">Подкатегория</label>
                    <select id="subcategory_id" name="subcategory_id">
                        <option value="">Все подкатегории</option>
                        @foreach ($subcategories as $sub)
                            <option value="{{ $sub->id }}" @selected((int) request('subcategory_id') === $sub->id)>{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="manufacturer_id">Производство</label>
                    <select id="manufacturer_id" name="manufacturer_id">
                        <option value="">Все производители</option>
                        @foreach ($manufacturers as $mfr)
                            <option value="{{ $mfr->id }}" @selected((int) request('manufacturer_id') === $mfr->id)>{{ $mfr->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="size_id">Доступный размер</label>
                    <select id="size_id" name="size_id">
                        <option value="">Любой размер</option>
                        @foreach ($sizes as $size)
                            <option value="{{ $size->id }}" @selected((int) request('size_id') === $size->id)>{{ $size->formattedValue() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label for="sort">Сортировка</label>
                    <select id="sort" name="sort">
                        <option value="default" @selected(request('sort', 'default') === 'default')>По умолчанию</option>
                        <option value="price_asc" @selected(request('sort') === 'price_asc')>Цена: по возрастанию</option>
                        <option value="price_desc" @selected(request('sort') === 'price_desc')>Цена: по убыванию</option>
                        <option value="name_asc" @selected(request('sort') === 'name_asc')>По наименованию (А–Я)</option>
                        <option value="stock_asc" @selected(request('sort') === 'stock_asc')>Остаток: сначала меньше</option>
                        <option value="stock_desc" @selected(request('sort') === 'stock_desc')>Остаток: сначала больше</option>
                    </select>
                </div>

                <div class="filters-actions">
                    <button type="submit" class="btn btn-primary">Применить</button>
                    <a href="{{ route('catalog') }}" class="btn btn-secondary">Сбросить</a>
                </div>
            </div>
        </form>
    @endauth

    <div class="products-list">
        @forelse ($products as $product)
            @php
                $totalQty = $product->totalQuantity();
                $isLow = $product->isLowStock();
                $sortedItems = $product->stockItems->sortBy(fn ($i) => (float) ($i->size?->value ?? 0));
                $availableItems = $sortedItems->filter(fn ($i) => $i->quantity > 0);
            @endphp
            <article class="product-card {{ $isLow ? 'low-stock' : '' }}">
                <div class="product-image-box">
                    <img
                        src="{{ $product->imageUrl() }}"
                        alt="{{ $product->name }}"
                        onerror="this.onerror=null;this.src='{{ asset('images/picture.png') }}';"
                    >
                </div>

                <div class="product-info">
                    <div class="product-tags">
                        <span class="tag">{{ $product->category?->name }}</span>
                        <span class="tag">{{ $product->subcategory?->name }}</span>
                        <span class="tag">{{ $product->manufacturer?->name }}</span>
                    </div>

                    <h3>{{ $product->name }}</h3>

                    <p class="product-desc">{{ $product->description }}</p>
                    <p class="product-meta"><strong>Состав:</strong> {{ $product->composition }}</p>
                    <p class="product-meta"><strong>Размерный ряд:</strong> {{ $product->sizeRange() }}</p>

                    <div class="sizes-chips">
                        @foreach ($sortedItems as $st)
                            <span class="size-chip {{ $st->quantity === 0 ? 'out' : '' }}">
                                р. {{ $st->size?->formattedValue() }} — {{ $st->quantity }} шт.
                            </span>
                        @endforeach
                    </div>
                </div>

                <div class="product-buy">
                    <div class="product-price">{{ number_format($product->price, 0, ',', ' ') }} руб.</div>
                    <div class="stock-label">
                        Всего доступно: {{ $totalQty }} шт.
                        @if ($isLow)
                            (мало на складе)
                        @endif
                    </div>

                    @auth
                        @if ($availableItems->isNotEmpty())
                            <form method="POST" action="{{ route('cart.add') }}">
                                @csrf
                                <div class="form-group">
                                    <label for="size-{{ $product->id }}">Размер</label>
                                    <select id="size-{{ $product->id }}" name="stock_item_id" required>
                                        @foreach ($availableItems as $st)
                                            <option value="{{ $st->id }}">
                                                Размер {{ $st->size?->formattedValue() }} (доступно {{ $st->quantity }} шт.)
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="qty-{{ $product->id }}">Количество</label>
                                    <input id="qty-{{ $product->id }}" type="number" name="quantity" value="1" min="1" max="99" required>
                                </div>
                                <button type="submit" class="btn btn-primary" style="width:100%;">Добавить в заказ</button>
                            </form>
                        @else
                            <p class="stock-label">Нет в наличии</p>
                        @endif
                    @else
                        <p class="page-subtitle">Войдите в систему, чтобы выбрать размер и оформить заказ.</p>
                    @endauth
                </div>
            </article>
        @empty
            <div class="panel">
                <p>По заданным параметрам товары не найдены.</p>
            </div>
        @endforelse
    </div>
</x-layout>
