<x-layout title="Восстановление пароля">
    <div class="page-header">
        <h1>Восстановление пароля</h1>
    </div>

    <div class="panel narrow-panel">
        <p class="page-subtitle" style="margin-bottom: 14px;">
            Укажите логин, номер телефона или e-mail учётной записи и задайте новый пароль.
        </p>

        <form method="POST" action="{{ route('password.update') }}">
            @csrf

            <div class="form-group">
                <label for="identifier">Логин, номер телефона или e-mail</label>
                <input id="identifier" type="text" name="identifier" value="{{ old('identifier', auth()->user()?->login) }}" required>
            </div>

            <div class="form-group">
                <label for="password">Новый пароль</label>
                <input id="password" type="password" name="password" minlength="6" required>
            </div>

            <div class="form-group">
                <label for="password_confirmation">Подтверждение нового пароля</label>
                <input id="password_confirmation" type="password" name="password_confirmation" minlength="6" required>
            </div>

            <div class="actions-inline">
                <button type="submit" class="btn btn-primary">Сохранить новый пароль</button>
                <a href="{{ auth()->check() ? route('profile') : route('login') }}" class="btn btn-secondary">Отмена</a>
            </div>
        </form>
    </div>
</x-layout>
