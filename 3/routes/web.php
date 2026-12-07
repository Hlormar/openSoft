<?php

use App\Http\Controllers\FractionController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/fractions');

// Только для авторизованных пользователей.
// Важно: create (/fractions/create) должен быть объявлен раньше show (/fractions/{fraction}),
// иначе "create" попадёт в route model binding как id.
Route::middleware('auth')->group(function () {
    Route::resource('fractions', FractionController::class)->except(['index', 'show']);

    // Восстановление мягко удалённой фракции (только администратор).
    Route::post('/fractions/{fraction}/restore', [FractionController::class, 'restore'])
        ->name('fractions.restore')
        ->withTrashed();

    // Безвозвратное удаление (только администратор).
    Route::delete('/fractions/{fraction}/force-delete', [FractionController::class, 'forceDestroy'])
        ->name('fractions.forceDelete')
        ->withTrashed();

    // Оставить комментарий к фракции (только авторизованные).
    Route::post('/fractions/{fraction}/comments', [CommentController::class, 'store'])
        ->name('comments.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])
        ->name('comments.destroy');

    // Подписка / отписка от пользователя.
    Route::post('/users/{user}/follow', [FollowController::class, 'store'])
        ->name('users.follow');
    Route::delete('/users/{user}/follow', [FollowController::class, 'destroy'])
        ->name('users.unfollow');

    // Лента: карточки пользователей, на которых подписан текущий пользователь.
    Route::get('/feed', [FractionController::class, 'feed'])->name('feed');
});

// Публичные действия: список и просмотр.
Route::resource('fractions', FractionController::class)->only(['index', 'show']);

// Список всех пользователей (страница users.blade).
Route::get('/users', [UserController::class, 'show'])->name('users.show');

// Карточки конкретного пользователя (поиск пользователя по name, а не по id).
Route::get('/users/{user:name}/fractions', [FractionController::class, 'index'])
    ->name('users.fractions');

require __DIR__.'/auth.php';
