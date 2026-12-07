@extends('layouts.base')

@section('title', 'Вход')

@section('content')
<div class="container py-4 text-light" style="max-width: 480px;">
    <h1 class="text-light mb-4">Вход</h1>

    <form action="{{ route('login') }}" method="POST">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label text-light">Email</label>
            <input
                type="email"
                class="form-control form-control-dark @error('email') is-invalid @enderror"
                id="email"
                name="email"
                value="{{ old('email') }}"
                pattern="\S+"
                title="Пробелы не допускаются"
                required
                autofocus
            >
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label text-light">Пароль</label>
            <input
                type="password"
                class="form-control form-control-dark @error('password') is-invalid @enderror"
                id="password"
                name="password"
                required
            >
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3 form-check">
            <input type="checkbox" class="form-check-input" id="remember" name="remember">
            <label class="form-check-label text-light" for="remember">Запомнить меня</label>
        </div>

        <button type="submit" class="btn btn-primary">Войти</button>
        <a href="{{ route('register') }}" class="btn btn-secondary">Регистрация</a>
    </form>
</div>
@endsection
