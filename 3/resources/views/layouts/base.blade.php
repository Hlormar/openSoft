<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Warhammer 40,000')</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ mix('css/style.css') }}">
</head>

<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a href="{{ route('users.show') }}" class="btn btn-outline-light me-3">
                <i class="fas fa-users"></i> Пользователи
            </a>

            <a class="navbar-brand" href="{{ route('fractions.index') }}">
                <img class="img-fluid" src="/storage/laravel/res/40k_Logo_Colour_1.webp" alt="Warhammer" height="40">
                Warhammer 40,000
            </a>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                    @auth
                        <li class="nav-item">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger">
                                    <i class="fas fa-sign-out-alt"></i> Выйти
                                </button>
                            </form>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('users.fractions', auth()->user()->name) }}" class="btn btn-outline-light">
                                <i class="fas fa-user"></i> Мои карточки
                            </a>
                        </li>
                        <li class="nav-item">
                            <a id="btn-create" href="{{ route('fractions.create') }}" class="btn btn-outline-info">
                                <i class="fas fa-share-alt"></i>  Добавить
                            </a>
                        </li>
                    @endauth

                    @guest
                        <li class="nav-item">
                            <a href="{{ route('login') }}" class="btn btn-outline-light">
                                <i class="fas fa-sign-in-alt"></i> Вход
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('register') }}" class="btn btn-outline-light">
                                <i class="fas fa-user-plus"></i> Регистрация
                            </a>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    

    <main>    
        <!-------------------------->
        <div class="container mt-5 pt-5 mb-5">
        @yield('content')
        <!-------------------------->
    </main>

    <!-- Footer -->
    <footer class="bg-dark bd-footer text-white text-center pt-3 mt-auto ">
        <p>Ермолаев Константин Дмитриевич {{$websiteDate->date}}</p>
        <div>
            <img class="social-media-icon img-fluid" src="/storage/laravel/res/telegram-icon-free-png-3410861026.png" alt="tg">
            <img class="social-media-icon img-fluid" src="/storage/laravel/res/youtube-icon-for-web-design-free-png-1319777305.png" alt="yt">
        </div>
    </footer>

    @stack('scripts')
    <script src="{{ mix('js/app.js') }}"></script>
</body>
</html>