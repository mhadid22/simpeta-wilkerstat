<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);

        User::create([
            'name' => 'Administrator',
            'email' => 'admin@bps.go.id',
            'role' => 'administrator',
            'password' => Hash::make('admin'),
        ]);

        User::create([
            'name' => 'Operator',
            'email' => 'operator@bps.go.id',
            'role' => 'operator',
            'password' => Hash::make('operator'),
        ]);
    }
}
