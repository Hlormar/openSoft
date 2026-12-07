<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

class Comment extends Model
{
    protected $fillable = [
        'user_id',
        'fraction_id',
        'content',
    ];

    protected static function booted(): void
    {
        static::creating(function (Comment $comment) {
            if (! auth()->check()) {
                return;
            }

            if (Gate::denies('create-comment', $comment->fraction)) {
                throw new AuthorizationException('Недостаточно прав для добавления комментария.');
            }

            if ($comment->user_id === null) {
                $comment->user_id = auth()->id();
            }
        });

        // Удаление: автор или администратор.
        static::deleting(function (Comment $comment) {
            if (! auth()->check()) {
                return;
            }

            if (Gate::denies('delete-comment', $comment)) {
                throw new AuthorizationException('Удалять можно только свои комментарии.');
            }
        });
    }

    //автор
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    //карточка
    public function fraction(): BelongsTo
    {
        return $this->belongsTo(Fraction::class);
    }

    //для раздела в модальном окне карточки
    public function toModalArray(?User $viewer = null, ?array $followingIds = null): array
    {
        $followingIds ??= $viewer
            ? $viewer->following()->pluck('users.id')->all()
            : [];

        return [
            'id' => $this->id,
            'content' => $this->content,
            'user' => $this->user?->name ?? 'Неизвестный пользователь',
            'user_id' => $this->user_id,
            'is_following' => in_array($this->user_id, $followingIds, true),
            'can_delete' => $viewer
                ? Gate::forUser($viewer)->allows('delete-comment', $this)
                : false,
            'created_at' => $this->created_at?->format('d.m.Y H:i'),
        ];
    }
}
