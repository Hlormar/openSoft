@extends('layouts.base')

@section('title', 'Регистрация')

@section('content')
<div class="container py-4 text-light" style="max-width: 480px;">
    <h1 class="text-light mb-4">Регистрация</h1>

    <form action="{{ route('register') }}" method="POST">
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label text-light">Имя</label>
            <input
                type="text"
                class="form-control form-control-dark @error('name') is-invalid @enderror"
                id="name"
                name="name"
                value="{{ old('name') }}"
                maxlength="255"
                pattern="\S+"
                title="Пробелы не допускаются"
                required
                autofocus
            >
            @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label text-light">Email</label>
            <input
                type="email"
                class="form-control form-control-dark @error('email') is-invalid @enderror"
                id="email"
                name="email"
                value="{{ old('email') }}"
                maxlength="255"
                required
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

        <div class="mb-3">
            <label for="password_confirmation" class="form-label text-light">Повторите пароль</label>
            <input
                type="password"
                class="form-control form-control-dark"
                id="password_confirmation"
                name="password_confirmation"
                required
            >
        </div>

        <button type="submit" class="btn btn-primary">Зарегистрироваться</button>
        <a href="{{ route('login') }}" class="btn btn-secondary">Вход</a>
    </form>
</div>
@endsection
