<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WebsiteDate;

class UserController extends Controller
{
    /**
     * Список всех пользователей (user:name).
     */
    public function show()
    {
        $users = User::orderBy('name')->get();
        $websiteDate = WebsiteDate::first();

        // id подписок
        $followingIds = auth()->check()
            ? auth()->user()->following()->pluck('users.id')->all()
            : [];

        return view('users', compact('users', 'websiteDate', 'followingIds'));
    }
}
