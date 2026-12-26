<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class KataSandiTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_menolak_tanpa_kata_sandi(): void
    {
        config(['simpeta.admin.password' => null]);

        $this->expectException(RuntimeException::class);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_membuat_admin_dan_tidak_menimpa_yang_sudah_ada(): void
    {
        config(['simpeta.admin.password' => 'sandi-awal-yang-panjang']);
        $this->seed(DatabaseSeeder::class);

        config(['simpeta.admin.password' => 'sandi-lain-yang-panjang']);
        $this->seed(DatabaseSeeder::class);

        $admin = User::sole();
        $this->assertTrue($admin->isAdministrator());
        $this->assertTrue(Hash::check('sandi-awal-yang-panjang', $admin->password));
    }

    public function test_perintah_ganti_kata_sandi(): void
    {
        $user = User::factory()->create(['username' => 'budi']);
        $tanya = 'Kata sandi baru (minimal 12 karakter)';

        $this->artisan('pengguna:sandi', ['username' => 'budi'])
            ->expectsQuestion($tanya, 'budi')->assertFailed();
        $this->assertTrue(Hash::check('password', $user->refresh()->password));

        $this->artisan('pengguna:sandi', ['username' => 'budi'])
            ->expectsQuestion($tanya, 'sandi-baru-panjang')
            ->expectsQuestion('Ulangi kata sandi baru', 'sandi-baru-panjang')->assertSuccessful();
        $this->assertTrue(Hash::check('sandi-baru-panjang', $user->refresh()->password));
    }
}
