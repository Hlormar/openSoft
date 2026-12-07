<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;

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

    /**
     * Владелец фракции.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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