<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Str;

class FinanceUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'finance@urbanoffice.com'],
            [
                'name' => 'Finance Admin',
                // Cast 'password' => 'hashed' di model User meng-hash otomatis.
                // Jangan Hash::make() (akan double-hash & login gagal).
                'password' => env('FINANCE_USER_DEFAULT_PASSWORD', Str::random(16)),
                'role' => 'finance',
                'telephone' => '081234567890',
                'alamat' => 'Urban Office HQ',
            ]
        );
    }
}
