<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Buat administrator pertama. Pengguna lain ditambahkan lewat halaman Pengaturan.
     */
    public function run(): void
    {
        $admin = config('simpeta.admin');

        // Akun yang sudah ada tidak diubah
        if (User::where('username', $admin['username'])->exists()) {
            return;
        }

        if (strlen((string) $admin['password']) < 12 || $admin['password'] === $admin['username']) {
            throw new RuntimeException('Isi SIMPETA_ADMIN_PASSWORD di .env (minimal 12 karakter) sebelum menjalankan seeder.');
        }

        User::create($admin + ['role' => 'administrator']);
    }
}
