<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Schedule;
use App\Models\Shift;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Ringkasan kehadiran hari ini untuk dashboard admin. */
class TodaySummary
{
    /** @param array<int>|null $employeeIds null = semua karyawan */
    public function __construct(private ?array $employeeIds = null, private ?Carbon $now = null)
    {
        $this->now ??= now();
    }

    public function scheduledQuery(): Builder
    {
        return Schedule::query()
            ->whereDate('work_date', $this->now->toDateString())
            ->whereNotNull('shift_id')
            ->whereHas('employee', fn ($q) => $q->where('is_active', true))
            ->when($this->employeeIds !== null, fn ($q) => $q->whereIn('employee_id', $this->employeeIds));
    }

    private function attendanceQuery(): Builder
    {
        return Attendance::query()
            ->whereDate('work_date', $this->now->toDateString())
            ->whereNotNull('check_in_at')
            ->when($this->employeeIds !== null, fn ($q) => $q->whereIn('employee_id', $this->employeeIds));
    }

    /** Terjadwal, shift-nya sudah mulai lewat toleransi, tapi belum absen masuk. */
    public function notCheckedInQuery(): Builder
    {
        $checkedIn = $this->attendanceQuery()->pluck('employee_id');

        return $this->scheduledQuery()
            ->whereNotIn('employee_id', $checkedIn)
            ->whereIn('shift_id', $this->startedShiftIds());
    }

    /** Shift yang jam mulainya (+ toleransi) sudah lewat hari ini. Dihitung di PHP agar sama di SQLite & MySQL. */
    private function startedShiftIds(): array
    {
        $date = $this->now->toDateString();

        return Shift::all()
            ->filter(fn (Shift $s) => Carbon::parse("$date {$s->start_time}")->addMinutes($s->late_tolerance_minutes)->lte($this->now))
            ->pluck('id')->all();
    }

    /** @return array{scheduled:int, present:int, late:int, absent:int, flagged:int} */
    public function counts(): array
    {
        return [
            'scheduled' => $this->scheduledQuery()->count(),
            'present' => $this->attendanceQuery()->count(),
            'late' => $this->attendanceQuery()->where('late_minutes', '>', 0)->count(),
            'absent' => $this->notCheckedInQuery()->count(),
            'flagged' => $this->attendanceQuery()->whereNotNull('flags')->count(),
        ];
    }
}
