<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // super_admin, hr_admin, karyawan. "Atasan" ditentukan dari relasi bawahan, bukan peran.
            $table->string('role')->default('karyawan')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('work_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedSmallInteger('radius_m')->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_location_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // Pagi, Siang, Malam
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('late_tolerance_minutes')->default(10);
            $table->unsignedSmallInteger('checkin_open_minutes')->default(60);
            $table->timestamps();
            $table->unique(['work_location_id', 'name']);
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('employee_number')->unique();
            $table->string('full_name');
            // Identitas
            $table->string('nik', 16)->nullable();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('gender', 1)->nullable(); // L / P
            $table->string('religion')->nullable();
            $table->string('marital_status')->nullable();
            $table->unsignedTinyInteger('dependents')->default(0);
            $table->string('blood_type', 3)->nullable();
            // Kontak
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address_ktp')->nullable();
            $table->text('address_domicile')->nullable();
            $table->string('emergency_name')->nullable();
            $table->string('emergency_relation')->nullable();
            $table->string('emergency_phone')->nullable();
            // Kepegawaian
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('primary_location_id')->nullable()->constrained('work_locations')->nullOnDelete();
            $table->string('employment_status')->default('tetap'); // tetap, kontrak, harian, magang
            $table->date('join_date')->nullable();
            $table->date('contract_end_date')->nullable();
            $table->date('exit_date')->nullable();
            // Pajak & jaminan sosial
            $table->string('npwp')->nullable();
            $table->string('ptkp_status')->nullable();
            $table->string('bpjs_kesehatan')->nullable();
            $table->string('bpjs_ketenagakerjaan')->nullable();
            // Rekening
            $table->string('bank_name')->nullable();
            $table->string('bank_account')->nullable();
            $table->string('bank_holder')->nullable();
            // Pendidikan
            $table->string('education_level')->nullable();
            $table->string('education_major')->nullable();
            $table->string('education_institution')->nullable();
            // Lain-lain
            $table->string('photo_path')->nullable();
            $table->string('device_id')->nullable(); // satu akun terikat satu perangkat
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('employee_work_location', function (Blueprint $table) {
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_location_id')->constrained()->cascadeOnDelete();
            $table->primary(['employee_id', 'work_location_id']);
        });

        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('work_date');
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete(); // null = Off
            $table->timestamps();
            $table->unique(['employee_id', 'work_date']);
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name');
            $table->string('type')->default('nasional'); // nasional, cuti_bersama, perusahaan
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $table->date('work_date'); // tanggal shift dimulai (shift malam tetap di tanggal mulai)

            $table->timestamp('check_in_at')->nullable();
            $table->decimal('check_in_lat', 10, 7)->nullable();
            $table->decimal('check_in_lng', 10, 7)->nullable();
            $table->unsignedSmallInteger('check_in_accuracy_m')->nullable();
            $table->unsignedInteger('check_in_distance_m')->nullable();
            $table->foreignId('check_in_location_id')->nullable()->constrained('work_locations')->nullOnDelete();
            $table->string('check_in_photo')->nullable();

            $table->timestamp('check_out_at')->nullable();
            $table->decimal('check_out_lat', 10, 7)->nullable();
            $table->decimal('check_out_lng', 10, 7)->nullable();
            $table->unsignedSmallInteger('check_out_accuracy_m')->nullable();
            $table->unsignedInteger('check_out_distance_m')->nullable();
            $table->foreignId('check_out_location_id')->nullable()->constrained('work_locations')->nullOnDelete();
            $table->string('check_out_photo')->nullable();

            $table->unsignedSmallInteger('late_minutes')->default(0);
            $table->unsignedSmallInteger('early_leave_minutes')->default(0);
            $table->json('flags')->nullable(); // tanda mencurigakan: akurasi_sempurna, koordinat_berulang, lompatan_lokasi
            $table->string('device_id')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'work_date']);
        });

        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('corrected_by')->constrained('users');
            $table->json('before');
            $table->json('after');
            $table->text('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_corrections');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('employee_work_location');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('shifts');
        Schema::dropIfExists('work_locations');
        Schema::dropIfExists('positions');
        Schema::dropIfExists('departments');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
