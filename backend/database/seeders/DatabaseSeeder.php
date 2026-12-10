<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Password admin TIDAK hardcoded dan TIDAK diambil dari repository.
        // Di production, ADMIN_PASSWORD wajib diisi (docker-compose meneruskan
        // nilainya dari .env). Tanpa itu seeder sengaja gagal.
        $password = env('ADMIN_PASSWORD');

        if (blank($password)) {
            if (app()->environment('production')) {
                throw new \RuntimeException(
                    'ADMIN_PASSWORD wajib diisi pada file .env untuk menjalankan seeder di production.'
                );
            }

            // Hanya untuk APP_ENV=local/testing: buat password acak sekali pakai
            // dan tampilkan di console agar pengembang bisa login.
            $password = \Illuminate\Support\Str::password(16);
            $this->command?->warn('ADMIN_PASSWORD kosong; password admin lokal sementara: '.$password);
        }

        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@inventaris.test')],
            [
                'name' => 'Admin Inventaris',
                'password' => Hash::make($password),
            ],
        );

        $this->call(BarangSeeder::class);
    }
}