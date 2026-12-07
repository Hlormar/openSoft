<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Fraction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{

    public function store(Request $request, Fraction $fraction)
    {
        Gate::authorize('create-comment', $fraction);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $comment = $fraction->comments()->create([
            'user_id' => $request->user()->id,
            'content' => $validated['content'],
        ]);

        $comment->load('user');

        if ($request->expectsJson()) {
            return response()->json([
                'comment' => $comment->toModalArray($request->user()),
            ], 201);
        }

        return redirect()->back();
    }

    public function destroy(Request $request, Comment $comment)
    {
        Gate::authorize('delete-comment', $comment);

        $comment->delete();

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return redirect()->back();
    }
}
