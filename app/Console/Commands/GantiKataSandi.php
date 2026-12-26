<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GantiKataSandi extends Command
{
    protected $signature = 'pengguna:sandi {username : Username pengguna}';

    protected $description = 'Ganti kata sandi pengguna dan keluarkan dari semua perangkat';

    public function handle(): int
    {
        $user = User::where('username', $this->argument('username'))->first();

        if (! $user) {
            $this->error('Pengguna tidak ditemukan.');

            return self::FAILURE;
        }

        $sandi = (string) $this->secret('Kata sandi baru (minimal 12 karakter)');

        if (strlen($sandi) < 12 || $sandi === $user->username) {
            $this->error('Kata sandi minimal 12 karakter dan tidak boleh sama dengan username.');

            return self::FAILURE;
        }

        if ($sandi !== (string) $this->secret('Ulangi kata sandi baru')) {
            $this->error('Kedua kata sandi tidak sama.');

            return self::FAILURE;
        }

        $user->forceFill(['password' => $sandi, 'remember_token' => Str::random(60)])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $user->id)->delete();
        }

        $this->info("Kata sandi {$user->username} berhasil diganti.");

        return self::SUCCESS;
    }
}
