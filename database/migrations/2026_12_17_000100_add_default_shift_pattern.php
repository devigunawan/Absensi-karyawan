<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            // Shift tetap: dipakai otomatis setiap hari kerja, kecuali ada jadwal manual.
            $table->foreignId('default_shift_id')->nullable()->after('primary_location_id')->constrained('shifts')->nullOnDelete();
            $table->json('work_days')->nullable()->after('default_shift_id'); // ISO 1=Senin … 7=Minggu
        });
        Schema::table('schedules', function (Blueprint $table) {
            $table->boolean('is_auto')->default(false)->after('shift_id'); // true = dibuat dari shift tetap
        });
    }

    public function down(): void
    {
        Schema::table('schedules', fn (Blueprint $t) => $t->dropColumn('is_auto'));
        Schema::table('employees', function (Blueprint $t) {
            $t->dropConstrainedForeignId('default_shift_id');
            $t->dropColumn('work_days');
        });
    }
};
