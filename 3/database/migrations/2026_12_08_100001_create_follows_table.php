<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Pivot-таблица связи M-N "пользователь подписан на пользователя".
     */
    public function up(): void
    {
        Schema::create('follows', function (Blueprint $table) {
            $table->id();

            // Кто подписывается.
            $table->foreignId('follower_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // На кого подписываются.
            $table->foreignId('followed_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->timestamps();

            // Одна и та же подписка не может дублироваться.
            $table->unique(['follower_id', 'followed_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('follows');
    }
};
