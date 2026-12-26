<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username', 50)->unique(); // diambil otomatis dari email sebelum tanda @
            $table->string('nip', 20)->nullable()->unique();
            $table->string('email')->unique();
            $table->string('jabatan')->nullable();
            $table->enum('role', ['administrator', 'viewer', 'operator'])
                ->default('operator');
            $table->foreignId('satuan_kerja_id')->nullable()
                ->constrained('satuan_kerjas')->nullOnDelete();
            // wilayah default milik user (untuk operator, biasanya level kecamatan/desa)
            $table->foreignId('wilayah_id')->nullable()
                ->constrained('wilayahs')->nullOnDelete();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
