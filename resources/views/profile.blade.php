<x-layout title="Личный профиль">
    <div class="page-header">
        <div>
            <h1>Личный профиль</h1>
            <p class="page-subtitle">Логин: {{ $user->login }} · Роль: {{ $user->role?->name }}</p>
        </div>
        <a href="{{ route('cart') }}" class="btn btn-primary">Перейти к оформлению заказа</a>
    </div>

    <div class="profile-grid">
        <div>
            <section class="panel">
                <h2>Личные данные</h2>
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PATCH')

                    <div class="form-group">
                        <label for="last_name">Фамилия</label>
                        <input id="last_name" type="text" name="last_name" value="{{ old('last_name', $user->last_name) }}" required>
                    </div>

                    <div class="form-group">
                        <label for="first_name">Имя</label>
                        <input id="first_name" type="text" name="first_name" value="{{ old('first_name', $user->first_name) }}" required>
                    </div>

                    <div class="form-group">
                        <label for="middle_name">Отчество</label>
                        <input id="middle_name" type="text" name="middle_name" value="{{ old('middle_name', $user->middle_name) }}">
                    </div>

                    <div class="form-group">
                        <label for="email">Электронная почта</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}">
                    </div>

                    <div class="form-group">
                        <label for="phone">Номер телефона</label>
                        <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}">
                    </div>

                    <button type="submit" class="btn btn-primary">Сохранить данные</button>
                </form>
            </section>

            <section class="panel panel-tinted">
                <h2>Изменение пароля</h2>
                <form method="POST" action="{{ route('profile.password') }}">
                    @csrf
                    @method('PATCH')

                    <div class="form-group">
                        <label for="current_password">Текущий пароль</label>
                        <input id="current_password" type="password" name="current_password" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Новый пароль</label>
                        <input id="password" type="password" name="password" minlength="6" required>
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Подтверждение пароля</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" minlength="6" required>
                    </div>

                    <div class="actions-inline">
                        <button type="submit" class="btn btn-primary">Изменить пароль</button>
                        <a href="{{ route('password.request') }}" class="btn btn-secondary">Восстановить пароль</a>
                    </div>
                </form>
            </section>
        </div>

        <section class="panel">
            <h2>История заказов ({{ $orders->count() }})</h2>

            @forelse ($orders as $order)
                <div class="order-card">
                    <div class="order-card-head">
                        <div>
                            <strong>Заказ №{{ $order->id }}</strong> от {{ $order->order_date->format('d.m.Y') }}
                            <div class="page-subtitle">Клиент: {{ $order->customerFullName() }}</div>
                        </div>
                        <strong style="font-size: 18px;">{{ number_format($order->total_amount, 0, ',', ' ') }} руб.</strong>
                    </div>

                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Товарная позиция</th>
                                <th>Размер</th>
                                <th>Кол-во</th>
                                <th class="text-right">Цена за ед.</th>
                                <th class="text-right">Сумма</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>
                                        {{ $item->stockItem?->product?->name ?? 'Товар' }}
                                        <span class="page-subtitle">({{ $item->stockItem?->product?->manufacturer?->name }})</span>
                                    </td>
                                    <td>{{ $item->stockItem?->size?->formattedValue() }}</td>
                                    <td>{{ $item->quantity }} шт.</td>
                                    <td class="text-right">{{ number_format($item->unit_price, 0, ',', ' ') }} руб.</td>
                                    <td class="text-right">{{ number_format($item->lineTotal(), 0, ',', ' ') }} руб.</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @empty
                <p class="page-subtitle">У вас пока нет оформленных заказов.</p>
            @endforelse
        </section>
    </div>
</x-layout>
