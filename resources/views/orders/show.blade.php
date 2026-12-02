<x-layout title="Заказ №{{ $order->id }}">
    <div class="page-header">
        <div>
            <h1>Заказ №{{ $order->id }} от {{ $order->order_date->format('d.m.Y') }}</h1>
            <p class="page-subtitle">Клиент: {{ $order->customerFullName() }}</p>
        </div>
        <div class="actions-inline">
            <a href="{{ route('orders.index') }}" class="btn btn-secondary">К списку заказов</a>
            @if (auth()->user()->hasRole('Администратор'))
                <a href="{{ route('orders.edit', $order) }}" class="btn btn-primary">Редактировать заказ</a>
            @endif
            <form method="POST" action="{{ route('orders.destroy', $order) }}" onsubmit="return confirm('Удалить заказ №{{ $order->id }} и вернуть товары на склад?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">Удалить заказ</button>
            </form>
        </div>
    </div>

    <div class="panel panel-tinted">
        <div class="form-grid-3">
            <div><strong>Дата заказа:</strong> {{ $order->order_date->format('d.m.Y') }}</div>
            <div><strong>ФИО клиента:</strong> {{ $order->customerFullName() }}</div>
            <div><strong>Итоговая сумма:</strong> {{ number_format($order->total_amount, 0, ',', ' ') }} руб.</div>
        </div>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>Товарная позиция (модель и производитель)</th>
                <th>Размер</th>
                <th>Количество</th>
                <th class="text-right">Цена за единицу</th>
                <th class="text-right">Сумма</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>
                        <strong>{{ $item->stockItem?->product?->name ?? 'Товар' }}</strong>
                        <span class="page-subtitle">({{ $item->stockItem?->product?->manufacturer?->name }})</span>
                    </td>
                    <td>{{ $item->stockItem?->size?->formattedValue() }}</td>
                    <td>{{ $item->quantity }} шт.</td>
                    <td class="text-right">{{ number_format($item->unit_price, 0, ',', ' ') }} руб.</td>
                    <td class="text-right"><strong>{{ number_format($item->lineTotal(), 0, ',', ' ') }} руб.</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</x-layout>
