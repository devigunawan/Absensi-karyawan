<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo_path')->nullable();
            $table->string('primary_color', 7)->default('#000000');
            $table->timestamps();
        });

        // Saat migrasi ini dirilis, satu-satunya instalasi yang sudah berjalan adalah milik Hysses.
        // Instalasi baru (belum ada akun) mulai dari nilai bawaan yang netral.
        if (DB::table('users')->exists()) {
            DB::table('company_settings')->insert([
                'name' => 'Hysses', 'primary_color' => '#000000', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
