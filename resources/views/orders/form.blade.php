@php
    $isEdit = $order !== null;
    $title = $isEdit ? "Редактирование заказа №{$order->id}" : 'Добавление нового заказа';
    $initialItems = old('items');
    if ($initialItems === null) {
        if ($isEdit) {
            $initialItems = $order->items->map(fn ($it) => [
                'stock_item_id' => $it->stock_item_id,
                'quantity' => $it->quantity,
            ])->values()->all();
        } else {
            $firstAvailable = $stockItems->firstWhere('quantity', '>', 0);
            $initialItems = [
                ['stock_item_id' => $firstAvailable?->id ?? '', 'quantity' => 1],
            ];
        }
    }
@endphp
<x-layout :title="$title">
    <div class="page-header">
        <h1>{{ $title }}</h1>
        <a href="{{ route('orders.index') }}" class="btn btn-secondary">К списку заказов</a>
    </div>

    <form method="POST" action="{{ $isEdit ? route('orders.update', $order) : route('orders.store') }}" class="panel">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="form-grid-2">
            <div class="form-group">
                <label for="order_date">Дата заказа *</label>
                <input id="order_date" type="date" name="order_date" value="{{ old('order_date', $order?->order_date?->format('Y-m-d') ?? now()->toDateString()) }}" required>
            </div>

            <div class="form-group">
                <label for="user_id">Выбрать клиента из базы (необязательно)</label>
                <select id="user_id" name="user_id" onchange="fillClientFio(this)">
                    <option value="">— Ввести ФИО вручную —</option>
                    @foreach ($users as $u)
                        <option
                            value="{{ $u->id }}"
                            data-last="{{ $u->last_name }}"
                            data-first="{{ $u->first_name }}"
                            data-middle="{{ $u->middle_name ?? '' }}"
                            @selected((int) old('user_id', $order?->user_id) === $u->id)
                        >
                            {{ $u->fullName() }} ({{ $u->login }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="form-grid-3">
            <div class="form-group">
                <label for="customer_last_name">Фамилия клиента *</label>
                <input id="customer_last_name" type="text" name="customer_last_name" value="{{ old('customer_last_name', $order?->customer_last_name) }}" required>
            </div>

            <div class="form-group">
                <label for="customer_first_name">Имя клиента *</label>
                <input id="customer_first_name" type="text" name="customer_first_name" value="{{ old('customer_first_name', $order?->customer_first_name) }}" required>
            </div>

            <div class="form-group">
                <label for="customer_middle_name">Отчество клиента</label>
                <input id="customer_middle_name" type="text" name="customer_middle_name" value="{{ old('customer_middle_name', $order?->customer_middle_name) }}">
            </div>
        </div>

        <h2 style="margin-top: 14px;">Товарные позиции заказа</h2>
        <div id="items-container">
            @foreach ($initialItems as $idx => $row)
                <div class="order-row-item">
                    <select name="items[{{ $idx }}][stock_item_id]" class="item-select" onchange="recalcOrderTotal()" required>
                        @foreach ($stockItems as $st)
                            <option
                                value="{{ $st->id }}"
                                data-price="{{ $st->product->price }}"
                                @selected((int) ($row['stock_item_id'] ?? 0) === $st->id)
                            >
                                {{ $st->label() }} — {{ number_format($st->product->price, 0, ',', ' ') }} руб. (остаток: {{ $st->quantity }} шт.)
                            </option>
                        @endforeach
                    </select>
                    <input type="number" name="items[{{ $idx }}][quantity]" class="item-qty" value="{{ $row['quantity'] ?? 1 }}" min="1" max="99" oninput="recalcOrderTotal()" required>
                    <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)">Удалить</button>
                </div>
            @endforeach
        </div>

        <button type="button" class="btn btn-secondary btn-sm" onclick="addRow()" style="margin-top: 4px;">
            + Добавить товарную позицию
        </button>

        <div class="total-bar">
            <div class="total-sum">Итого: <span id="live-order-total">0</span> руб.</div>
            <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Сохранить изменения' : 'Создать заказ' }}</button>
        </div>
    </form>

    <template id="row-template">
        <div class="order-row-item">
            <select name="items[__IDX__][stock_item_id]" class="item-select" onchange="recalcOrderTotal()" required>
                @foreach ($stockItems as $st)
                    <option value="{{ $st->id }}" data-price="{{ $st->product->price }}">
                        {{ $st->label() }} — {{ number_format($st->product->price, 0, ',', ' ') }} руб. (остаток: {{ $st->quantity }} шт.)
                    </option>
                @endforeach
            </select>
            <input type="number" name="items[__IDX__][quantity]" class="item-qty" value="1" min="1" max="99" oninput="recalcOrderTotal()" required>
            <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)">Удалить</button>
        </div>
    </template>

    <script>
        let rowIndex = {{ count($initialItems) }};

        function fillClientFio(select) {
            const opt = select.options[select.selectedIndex];
            if (!opt || !opt.value) return;
            document.getElementById('customer_last_name').value = opt.dataset.last || '';
            document.getElementById('customer_first_name').value = opt.dataset.first || '';
            document.getElementById('customer_middle_name').value = opt.dataset.middle || '';
        }

        function addRow() {
            const tpl = document.getElementById('row-template').innerHTML.replaceAll('__IDX__', String(rowIndex++));
            document.getElementById('items-container').insertAdjacentHTML('beforeend', tpl);
            recalcOrderTotal();
        }

        function removeRow(btn) {
            const container = document.getElementById('items-container');
            if (container.children.length <= 1) return;
            btn.closest('.order-row-item').remove();
            recalcOrderTotal();
        }

        function recalcOrderTotal() {
            let sum = 0;
            document.querySelectorAll('#items-container .order-row-item').forEach(row => {
                const sel = row.querySelector('.item-select');
                const qty = parseInt(row.querySelector('.item-qty').value || '0', 10);
                const price = parseInt(sel.options[sel.selectedIndex]?.dataset.price || '0', 10);
                if (qty > 0 && price > 0) sum += qty * price;
            });
            document.getElementById('live-order-total').textContent = sum.toLocaleString('ru-RU');
        }

        recalcOrderTotal();
    </script>
</x-layout>
