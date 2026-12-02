<x-layout title="Управление заказами">
    <div class="page-header">
        <div>
            <h1>Список заказов</h1>
            <p class="page-subtitle">Всего заказов: {{ $orders->count() }}</p>
        </div>
        <a href="{{ route('orders.create') }}" class="btn btn-primary">Добавить заказ</a>
    </div>

    <form method="GET" action="{{ route('orders.index') }}" class="filters-bar">
        <div class="actions-inline">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Поиск по ФИО клиента или номеру заказа..." style="flex:1; min-width: 240px;">
            <button type="submit" class="btn btn-primary">Найти</button>
            <a href="{{ route('orders.index') }}" class="btn btn-secondary">Сбросить</a>
        </div>
    </form>

    <table class="data-table">
        <thead>
            <tr>
                <th>№ заказа</th>
                <th>Дата заказа</th>
                <th>ФИО клиента</th>
                <th>Позиций</th>
                <th class="text-right">Итоговая сумма</th>
                <th class="text-right">Действия</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><strong>#{{ $order->id }}</strong></td>
                    <td>{{ $order->order_date->format('d.m.Y') }}</td>
                    <td>{{ $order->customerFullName() }}</td>
                    <td>{{ $order->items_count }}</td>
                    <td class="text-right"><strong>{{ number_format($order->total_amount, 0, ',', ' ') }} руб.</strong></td>
                    <td class="text-right">
                        <div class="actions-inline" style="justify-content: flex-end;">
                            <a href="{{ route('orders.show', $order) }}" class="btn btn-secondary btn-sm">Состав</a>
                            @if (auth()->user()->hasRole('Администратор'))
                                <a href="{{ route('orders.edit', $order) }}" class="btn btn-primary btn-sm">Редактировать</a>
                            @endif
                            <form method="POST" action="{{ route('orders.destroy', $order) }}" onsubmit="return confirm('Удалить заказ №{{ $order->id }} и вернуть товары на склад?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Удалить</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Заказы не найдены.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</x-layout>
