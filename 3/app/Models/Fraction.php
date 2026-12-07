<?php

namespace App\Models;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Gate;

class Fraction extends Model
{
    use SoftDeletes;
    protected $table = 'Fractions';

    protected $fillable = [
        'name',
        'subtitle',
        'description',
        'image_path',
        'user_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (Fraction $fraction) {
            if (! auth()->check()) {
                return;
            }

            if (Gate::denies('create-fraction')) {
                throw new AuthorizationException('Недостаточно прав для создания фракции.');
            }

            if ($fraction->user_id === null) {
                $fraction->user_id = auth()->id();
            }
        });

        static::updating(function (Fraction $fraction) {
            if (! auth()->check()) {
                return;
            }

            $isRestoring = $fraction->isDirty('deleted_at') && $fraction->deleted_at === null;

            if ($isRestoring) {
                if (Gate::denies('restore-fraction', $fraction)) {
                    throw new AuthorizationException('Только администратор может восстановить фракцию.');
                }

                return;
            }

            if (Gate::denies('update-fraction', $fraction)) {
                throw new AuthorizationException('Редактировать можно только свои фракции.');
            }
        });

        // Мягкое удаление: только владелец
        static::deleting(function (Fraction $fraction) {
            if (! auth()->check() || $fraction->forceDeleting) {
                return;
            }

            if (Gate::denies('delete-fraction', $fraction)) {
                throw new AuthorizationException('Удалять можно только свои фракции.');
            }
        });

        // Восстановление: только администратор.
        static::restoring(function (Fraction $fraction) {
            if (! auth()->check()) {
                return;
            }

            if (Gate::denies('restore-fraction', $fraction)) {
                throw new AuthorizationException('Только администратор может восстановить фракцию.');
            }
        });

        // Безвозвратное удаление: только администратор.
        static::forceDeleting(function (Fraction $fraction) {
            if (! auth()->check()) {
                return;
            }

            if (Gate::denies('force-delete-fraction', $fraction)) {
                throw new AuthorizationException('Только администратор может удалить фракцию безвозвратно.');
            }
        });
    }

    /**
     * Владелец фракции.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    //Комментарии к фракции
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    protected function foundingDate(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value
                ? date('d.m.Y', strtotime($value))
                : null,

            set: fn ($value) => $value
                ? date('Y-m-d', strtotime($value))
                : null,
        );
    }
}