<?php

use App\Models\Attendance;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

// Foto selfie absensi dihapus otomatis setelah 12 bulan (keputusan HR). Data jam & lokasi tetap disimpan.
Artisan::command('absensi:hapus-foto-lama {--bulan=12}', function () {
    $cutoff = now()->subMonths((int) $this->option('bulan'))->toDateString();
    $count = 0;

    Attendance::query()
        ->whereDate('work_date', '<', $cutoff)
        ->where(fn ($q) => $q->whereNotNull('check_in_photo')->orWhereNotNull('check_out_photo'))
        ->chunkById(200, function ($rows) use (&$count) {
            foreach ($rows as $a) {
                Storage::disk('local')->delete(array_filter([$a->check_in_photo, $a->check_out_photo]));
                $a->forceFill(['check_in_photo' => null, 'check_out_photo' => null])->saveQuietly();
                $count++;
            }
        });

    $this->info("Foto dari {$count} absensi sebelum {$cutoff} dihapus.");
})->purpose('Hapus foto selfie absensi yang lebih tua dari 12 bulan');

Schedule::command('absensi:hapus-foto-lama')->dailyAt('01:30');

// Jadwal harian dari shift tetap karyawan, selalu tersedia 31 hari ke depan.
Artisan::command('absensi:isi-jadwal', function (App\Services\ScheduleGenerator $generator) {
    $this->info($generator->generateAll().' jadwal otomatis dibuat.');
})->purpose('Isi jadwal otomatis dari shift tetap karyawan');

Schedule::command('absensi:isi-jadwal')->dailyAt('00:10');
