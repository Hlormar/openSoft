@extends('layouts.base')

@section('title', 'Warhammer 40,000 — Factions')

@section('content')

    
        <h1 class="text-center text-white mb-4">Империя человечества</h1>

        <div class="toast-container position-fixed bottom-0 end-0 p-3">
            <div id="liveToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="toast-header">
                    <i class="fas fa-spinner fa-spin me-2 text-primary"></i>
                    <strong class="me-auto">Загрузка</strong>
                    <small>Сейчас</small>
                    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">
                    этот функционал недоступен.
                </div>
            </div>
        </div>

        <div class="row  row-cols-md-3 row-cols-lg-4 row-cols-xxl-5 g-4 justify-content-center" id="cards-container">

        @if ($fractions->isEmpty())
            <p class="text-center text-white w-100">Карточек пока нет.</p>
        @endif

        @foreach ($fractions as $fraction)
            
            <!-- Карточка -->
            <div class="col">
                <div class="card card-view h-100" data-bs-toggle="modal" data-bs-target="#fractionModal" data-url="{{ route('fractions.show', $fraction) }}">
                    <img src="{{ asset('storage/laravel/' . $fraction->image_path) }}" class="card-img-top img-fluid" alt="{{ $fraction->name}}">
                    <div class="card-body card-view-textbox">
                        <h3 class="card-title">{{ $fraction->name}}</h3>
                        <h4 class="card-subtitle mb-2">Fraction</h4>
                        <p class="card-text">{{ $fraction->subtitle}}</p>
                    </div>
                </div>
            </div>


        @endforeach
        <!-- Modal -->
        @include('partial.modal')

        </div>

        @if (auth()->check() && auth()->user()->is_admin && $trashedFractions->isNotEmpty())
            <h2 class="text-white mt-5 mb-3">Удалённые фракции</h2>

            <div class="row row-cols-md-3 row-cols-lg-4 row-cols-xxl-5 g-4 justify-content-center">
                @foreach ($trashedFractions as $fraction)
                    <div class="col">
                        <div class="card card-view h-100 opacity-50">
                            <img src="{{ asset('storage/laravel/' . $fraction->image_path) }}" class="card-img-top img-fluid" alt="{{ $fraction->name }}">
                            <div class="card-body card-view-textbox">
                                <h3 class="card-title">{{ $fraction->name }}</h3>
                                <h4 class="card-subtitle mb-2 text-danger">Удалено</h4>

                                <div class="d-flex gap-2 justify-content-center">
                                    <form method="POST" action="{{ route('fractions.restore', $fraction) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-sm">Восстановить</button>
                                    </form>

                                    <form method="POST" action="{{ route('fractions.forceDelete', $fraction) }}"
                                          onsubmit="return confirm('Удалить безвозвратно?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Удалить навсегда</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    <script src="{{ mix('js/main.js') }}"></script>


@endsection