<x-layout title="Вход в систему">
    <div class="page-header">
        <h1>Вход в систему «Чудо Обувь»</h1>
    </div>

    <div class="panel narrow-panel">
        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <div class="form-group">
                <label for="identifier">Логин, номер телефона или e-mail</label>
                <input id="identifier" type="text" name="identifier" value="{{ old('identifier') }}" placeholder="Например: isivanov" required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Пароль</label>
                <input id="password" type="password" name="password" required>
            </div>

            <div class="actions-inline" style="margin-top: 14px;">
                <button type="submit" class="btn btn-primary">Войти</button>
                <a href="{{ route('password.request') }}" class="btn btn-secondary">Забыли пароль?</a>
            </div>
        </form>

        <p class="page-subtitle" style="margin-top: 16px;">
            Нет учётной записи? <a href="{{ route('register') }}">Зарегистрироваться</a>
        </p>
    </div>
</x-layout>
