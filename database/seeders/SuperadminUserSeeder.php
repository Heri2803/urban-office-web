<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Str;

class SuperadminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Membuat 1 akun Super Admin (Pusat) untuk keperluan login & testing.
     * Password diambil dari .env (SUPERADMIN_DEFAULT_PASSWORD); jika kosong,
     * digenerate acak — cek output seeder untuk melihat nilainya.
     */
    public function run(): void
    {
        $password = env('SUPERADMIN_DEFAULT_PASSWORD');
        $generated = false;

        if (empty($password)) {
            $password = Str::random(16);
            $generated = true;
        }

        $user = User::updateOrCreate(
            ['email' => 'superadmin@urbanoffice.com'],
            [
                'name'        => 'Super Admin',
                // Cast 'password' => 'hashed' di model User meng-hash otomatis.
                // Jangan Hash::make() di sini (akan double-hash & login gagal).
                'password'    => $password,
                'role'        => 'superadmin',
                'telephone'   => '081200000000',
                'alamat'      => 'Urban Office HQ (Pusat)',
                'mitra_id'    => null, // Pusat: tidak terikat mitra manapun
                'location_id' => null, // Pusat: tidak terikat cabang manapun
            ]
        );

        $this->command->info("Super Admin siap: {$user->email}");
        if ($generated) {
            $this->command->warn("Password digenerate: {$password}");
            $this->command->warn("Simpan sekarang — tidak akan ditampilkan lagi. Atau set SUPERADMIN_DEFAULT_PASSWORD di .env.");
        }
    }
}
