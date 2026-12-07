<?php

namespace Database\Seeders;

use App\Models\Fraction;
use App\Models\User;
use Illuminate\Database\Seeder;

class FractionUserSeeder extends Seeder
{
    /**
     * Назначает владельцев (user_id) существующим фракциям.
     * Часть записей закрепляется за администраторами.
     */
    public function run(): void
    {
        $admins = User::where('is_admin', true)->get();
        $regularUsers = User::where('is_admin', false)->get();

        if ($admins->isEmpty() || $regularUsers->isEmpty()) {
            $this->command?->warn('Нет пользователей для назначения. Сначала запустите UserSeeder.');

            return;
        }

        $fractions = Fraction::all();

        if ($fractions->isEmpty()) {
            $this->command?->warn('Нет фракций для назначения. Сначала запустите FractionSeeder.');

            return;
        }

        // Половина записей (минимум одна) достаётся администраторам.
        $adminOwned = max(1, (int) ceil($fractions->count() / 2));

        foreach ($fractions->values() as $index => $fraction) {
            $owner = $index < $adminOwned
                ? $admins->random()
                : $regularUsers->random();

            $fraction->user_id = $owner->id;
            $fraction->save();
        }
    }
}
