<?php

namespace App\Providers;

use App\Models\Comment;
use App\Models\Fraction;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return config('app.frontend_url')."/password-reset/$token?email={$notifiable->getEmailForPasswordReset()}";
        });

        // создавать фракции может любой авторизованный пользователь.
        Gate::define('create-fraction', fn (User $user) => true);

        //редактировать и мягко удалять можно свои фракции, а администратору любые.
        Gate::define('update-fraction', fn (User $user, Fraction $fraction) => (bool) $user->is_admin || $user->id === $fraction->user_id);
        Gate::define('delete-fraction', fn (User $user, Fraction $fraction) => (bool) $user->is_admin || $user->id === $fraction->user_id);

        // восстанавливать и удалять безвозвратно может только администратор.
        Gate::define('restore-fraction', fn (User $user, Fraction $fraction) => (bool) $user->is_admin);
        Gate::define('force-delete-fraction', fn (User $user, Fraction $fraction) => (bool) $user->is_admin);

        // комментарии
        // оставлять может любой
        // удалять - автор или администратор
        Gate::define('create-comment', fn (User $user, Fraction $fraction) => true);
        Gate::define('delete-comment', fn (User $user, Comment $comment) => (bool) $user->is_admin || $user->id === $comment->user_id);

        // подписки
        // нельзя подписаться на самого себя
        Gate::define('follow-user', fn (User $user, User $target) => $user->id !== $target->id);
        Gate::define('unfollow-user', fn (User $user, User $target) => $user->id !== $target->id);
    }
}
