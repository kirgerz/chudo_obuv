<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
        ], [
            'identifier.required' => 'Введите логин, номер телефона или e-mail.',
            'password.required' => 'Введите пароль.',
        ]);

        $identifier = trim($data['identifier']);

        $user = User::where('login', $identifier)
            ->orWhere('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return back()
                ->withErrors(['identifier' => 'Неверный логин (телефон / e-mail) или пароль.'])
                ->onlyInput('identifier');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('catalog'))->with('status', 'Вы успешно вошли в систему.');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'last_name' => ['required', 'string', 'max:60'],
            'first_name' => ['required', 'string', 'max:60'],
            'middle_name' => ['nullable', 'string', 'max:60'],
            'login' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash:ascii', 'unique:users,login'],
            'email' => ['nullable', 'email', 'max:120', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'last_name.required' => 'Укажите фамилию.',
            'first_name.required' => 'Укажите имя.',
            'login.required' => 'Укажите логин.',
            'login.unique' => 'Этот логин уже занят.',
            'email.unique' => 'Этот e-mail уже используется.',
            'phone.unique' => 'Этот номер телефона уже используется.',
            'password.required' => 'Укажите пароль.',
            'password.min' => 'Пароль должен быть не короче 6 символов.',
            'password.confirmed' => 'Пароли не совпадают.',
        ]);

        $clientRole = Role::where('name', 'Авторизованный пользователь')->firstOrFail();

        $user = User::create([
            'role_id' => $clientRole->id,
            'last_name' => $data['last_name'],
            'first_name' => $data['first_name'],
            'middle_name' => $data['middle_name'] ?: null,
            'login' => $data['login'],
            'email' => $data['email'] ?: null,
            'phone' => $data['phone'] ?: null,
            'password' => $data['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('catalog')->with('status', 'Регистрация выполнена успешно.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.reset-password');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'identifier.required' => 'Укажите логин, телефон или e-mail аккаунта.',
            'password.required' => 'Введите новый пароль.',
            'password.min' => 'Пароль должен быть не короче 6 символов.',
            'password.confirmed' => 'Пароли не совпадают.',
        ]);

        $identifier = trim($data['identifier']);

        $user = User::where('login', $identifier)
            ->orWhere('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();

        if (! $user) {
            return back()
                ->withErrors(['identifier' => 'Пользователь с такими данными не найден.'])
                ->onlyInput('identifier');
        }

        $user->password = $data['password'];
        $user->save();

        if (Auth::check()) {
            return redirect()->route('profile')->with('status', 'Пароль успешно обновлён.');
        }

        return redirect()->route('login')->with('status', 'Пароль успешно восстановлен. Теперь вы можете войти.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('catalog')->with('status', 'Вы вышли из системы.');
    }
}
