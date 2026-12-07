<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FollowController extends Controller
{
    //подписаться
    public function store(Request $request, User $user)
    {
        // Пользователь не может подписаться на самого себя.
        if ($request->user()->is($user)) {
            abort(403, 'Нельзя подписаться на самого себя.');
        }

        Gate::authorize('follow-user', $user);

        $request->user()->following()->syncWithoutDetaching([$user->id]);

        return redirect()->back();
    }

    // отписаться
    public function destroy(Request $request, User $user)
    {
        Gate::authorize('unfollow-user', $user);

        $request->user()->following()->detach($user->id);

        return redirect()->back();
    }
}
