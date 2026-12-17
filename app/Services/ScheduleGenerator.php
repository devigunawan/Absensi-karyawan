<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Schedule;
use Illuminate\Support\Carbon;

/**
 * Mengisi jadwal otomatis dari shift tetap karyawan.
 * Jadwal yang diisi/diubah manual oleh HR tidak pernah ditimpa.
 * Semua hari di Kalender libur otomatis Off.
 */
class ScheduleGenerator
{
    public const DAYS_AHEAD = 31;

    public const DAY_NAMES = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    /** Isi jadwal untuk semua karyawan aktif. @return int jumlah baris dibuat */
    public function generateAll(?Carbon $from = null): int
    {
        return Employee::where('is_active', true)->whereNotNull('default_shift_id')->get()
            ->sum(fn (Employee $e) => $this->generate($e, $from));
    }

    /** Buang jadwal otomatis yang belum terpakai, lalu isi ulang (dipanggil saat shift tetap diubah). */
    public function regenerate(Employee $employee): int
    {
        $employee->refresh();
        $today = Carbon::today();
        $usedDates = Attendance::where('employee_id', $employee->id)->whereDate('work_date', '>=', $today->toDateString())
            ->pluck('work_date')->map(fn ($d) => Carbon::parse($d)->toDateString())->all();

        Schedule::where('employee_id', $employee->id)->where('is_auto', true)
            ->whereDate('work_date', '>=', $today->toDateString())
            ->get()
            ->reject(fn (Schedule $s) => in_array($s->work_date->toDateString(), $usedDates, true))
            ->each->delete();

        return $employee->is_active && $employee->default_shift_id ? $this->generate($employee) : 0;
    }

    public function generate(Employee $employee, ?Carbon $from = null): int
    {
        $from = ($from ?? Carbon::today())->copy()->startOfDay();
        $to = $from->copy()->addDays(self::DAYS_AHEAD - 1);
        $workDays = $employee->work_days ?: [1, 2, 3, 4, 5, 6];

        $existing = Schedule::where('employee_id', $employee->id)
            ->whereDate('work_date', '>=', $from->toDateString())->whereDate('work_date', '<=', $to->toDateString())
            ->pluck('work_date')->map(fn ($d) => Carbon::parse($d)->toDateString())->flip();
        $holidays = Holiday::whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString())
            ->pluck('date')->map(fn ($d) => Carbon::parse($d)->toDateString())->flip();

        $created = 0;
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $date = $d->toDateString();
            if (isset($existing[$date])) {
                continue;
            }
            $working = in_array($d->dayOfWeekIso, array_map('intval', $workDays), true) && ! isset($holidays[$date]);
            Schedule::create([
                'employee_id' => $employee->id,
                'work_date' => $date,
                'shift_id' => $working ? $employee->default_shift_id : null,
                'is_auto' => true,
            ]);
            $created++;
        }

        return $created;
    }
}
