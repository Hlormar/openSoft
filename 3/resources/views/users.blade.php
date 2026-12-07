@extends('layouts.base')

@section('title', 'Пользователи')

@section('content')

    <div class="container py-4 text-light">
        <h1 class="text-light mb-4">Пользователи</h1>

        @auth
            <a href="{{ route('feed') }}" class="btn btn-outline-info mb-3">
                <i class="fas fa-stream"></i> Лента
            </a>
        @endauth

        <ul class="list-group">
            @foreach ($users as $user)
                <li class="list-group-item bg-dark text-light border-secondary">
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="{{ route('users.fractions', $user->name) }}"
                           class="text-light text-decoration-none">
                            {{ $user->name }}
                        </a>

                        @auth
                            @if (auth()->id() !== $user->id)
                                @if (in_array($user->id, $followingIds))
                                    <form method="POST" action="{{ route('users.unfollow', $user) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            Отписаться
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('users.follow', $user) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-primary btn-sm">
                                            Подписаться
                                        </button>
                                    </form>
                                @endif
                            @endif
                        @endauth
                    </div>
                </li>
            @endforeach
        </ul>
    </div>

@endsection
