<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();

            // Автор комментария. Связан с таблицей users.
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Карточка фракции, к которой оставлен комментарий.
            $table->foreignId('fraction_id')
                ->constrained('Fractions')
                ->cascadeOnDelete();

            $table->text('content');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
