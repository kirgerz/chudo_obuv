<x-layout title="Регистрация">
    <div class="page-header">
        <h1>Регистрация нового пользователя</h1>
    </div>

    <div class="panel narrow-panel">
        <form method="POST" action="{{ route('register.store') }}">
            @csrf

            <div class="form-group">
                <label for="last_name">Фамилия *</label>
                <input id="last_name" type="text" name="last_name" value="{{ old('last_name') }}" required>
            </div>

            <div class="form-group">
                <label for="first_name">Имя *</label>
                <input id="first_name" type="text" name="first_name" value="{{ old('first_name') }}" required>
            </div>

            <div class="form-group">
                <label for="middle_name">Отчество</label>
                <input id="middle_name" type="text" name="middle_name" value="{{ old('middle_name') }}">
            </div>

            <div class="form-group">
                <label for="login">Логин *</label>
                <input id="login" type="text" name="login" value="{{ old('login') }}" required>
            </div>

            <div class="form-group">
                <label for="email">Электронная почта</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}">
            </div>

            <div class="form-group">
                <label for="phone">Номер телефона</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone') }}" placeholder="+79001234567">
            </div>

            <div class="form-group">
                <label for="password">Пароль (не менее 6 символов) *</label>
                <input id="password" type="password" name="password" minlength="6" required>
            </div>

            <div class="form-group">
                <label for="password_confirmation">Подтверждение пароля *</label>
                <input id="password_confirmation" type="password" name="password_confirmation" minlength="6" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Зарегистрироваться</button>
        </form>
    </div>
</x-layout>
