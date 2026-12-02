<x-layout title="Оформление заказа">
    <div class="page-header">
        <div>
            <h1>Оформление заказа (Корзина)</h1>
            <p class="page-subtitle">Клиент: {{ auth()->user()->fullName() }}</p>
        </div>
        <a href="{{ route('catalog') }}" class="btn btn-secondary">Вернуться в каталог</a>
    </div>

    @if ($rows === [])
        <div class="panel">
            <p style="margin-bottom: 12px;">В заказе пока нет выбранных пар обуви.</p>
            <a href="{{ route('catalog') }}" class="btn btn-primary">Выбрать обувь в каталоге</a>
        </div>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th>Модель и производитель</th>
                    <th>Размер</th>
                    <th>Доступно</th>
                    <th>Цена за ед.</th>
                    <th>Количество</th>
                    <th class="text-right">Сумма</th>
                    <th class="text-right">Действие</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    @php $st = $row['stock_item']; @endphp
                    <tr>
                        <td>
                            <strong>{{ $st->product->name }}</strong><br>
                            <span class="page-subtitle">{{ $st->product->manufacturer->name }} · {{ $st->product->category->name }}</span>
                        </td>
                        <td>{{ $st->size->formattedValue() }}</td>
                        <td>{{ $st->quantity }} шт.</td>
                        <td>{{ number_format($row['unit_price'], 0, ',', ' ') }} руб.</td>
                        <td>
                            <form method="POST" action="{{ route('cart.update', $st->id) }}" class="actions-inline">
                                @csrf
                                @method('PATCH')
                                <input type="number" name="quantity" value="{{ $row['quantity'] }}" min="1" max="{{ $st->quantity }}" style="width:74px;">
                                <button type="submit" class="btn btn-secondary btn-sm">Обновить</button>
                            </form>
                        </td>
                        <td class="text-right"><strong>{{ number_format($row['line_total'], 0, ',', ' ') }} руб.</strong></td>
                        <td class="text-right">
                            <form method="POST" action="{{ route('cart.remove', $st->id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Удалить</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="total-bar">
            <div class="total-sum">Итоговая сумма: {{ number_format($totalAmount, 0, ',', ' ') }} руб.</div>
            <form method="POST" action="{{ route('cart.checkout') }}">
                @csrf
                <button type="submit" class="btn btn-primary">Подтвердить и оформить заказ</button>
            </form>
        </div>
    @endif
</x-layout>
