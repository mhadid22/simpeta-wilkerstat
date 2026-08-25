<?php
/**
 * Wrapper Adminer supaya langsung masuk ke database SQLite
 * tanpa perlu mengisi username/password.
 *
 * PENTING:
 * - Taruh file ini di folder yang SAMA dengan adminer.php (misal: public/)
 * - Sesuaikan path database di bawah jika perlu
 * - JANGAN dipakai di server produksi / yang bisa diakses publik,
 *   karena siapa pun yang buka URL ini otomatis bisa lihat semua data.
 *   Cukup dipakai lokal saat development.
 */

function adminer_object()
{
    class AdminerSoftware extends \Adminer\Adminer
    {
        // Data koneksi otomatis (SQLite tidak butuh username/password sungguhan)
        function credentials()
        {
            return ['', 'root', '']; // [server, username, password]
        }

        // Database yang otomatis dibuka, samakan dengan path di aplikasi Laravel Anda
        function database()
        {
            return __DIR__ . '/../database/database.sqlite';
        }

        // Lewati proses cek login sepenuhnya
        function login($login, $password)
        {
            return true;
        }
    }

    return new AdminerSoftware;
}

// Panggil file adminer.php asli
include __DIR__ . '/adminer.php';