@extends('layouts.base')

@section('title', 'Пользователи')

@section('content')

    <div class="container py-4 text-light">
        <h1 class="text-light mb-4">Пользователи</h1>

        <ul class="list-group">
            @foreach ($users as $user)
                <li class="list-group-item bg-dark text-light border-secondary">
                    <a href="{{ route('users.fractions', $user->name) }}"
                       class="text-light text-decoration-none">
                        {{ $user->name }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

@endsection
