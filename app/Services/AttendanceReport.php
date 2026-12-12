<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Schedule;
use Illuminate\Support\Carbon;

/**
 * Data laporan kehadiran satu periode (biasanya satu bulan).
 * Cuti/sakit/lembur ditambahkan di Tahap 2; sekarang "Tidak hadir" = terjadwal tapi tidak absen masuk.
 */
class AttendanceReport
{
    public function __construct(
        private Carbon $from,
        private Carbon $to,
        private ?int $locationId = null,
        private ?Carbon $now = null,
    ) {
        $this->now ??= now();
    }

    public static function forMonth(string $yearMonth, ?int $locationId = null): self
    {
        $from = Carbon::createFromFormat('Y-m-d', "$yearMonth-01")->startOfDay();

        return new self($from, $from->copy()->endOfMonth(), $locationId);
    }

    public function periodLabel(): string
    {
        return $this->from->translatedFormat('F Y');
    }

    private function employees()
    {
        return Employee::query()
            ->with(['department', 'position', 'primaryLocation'])
            ->when($this->locationId, fn ($q) => $q->where('primary_location_id', $this->locationId))
            ->orderBy('employee_number')
            ->get();
    }

    /** @return array<int, array<int, mixed>> */
    public function summaryRows(): array
    {
        $employees = $this->employees();
        $ids = $employees->pluck('id');
        $lastCountedDay = $this->to->copy()->min($this->now->copy()->endOfDay());

        $schedules = Schedule::query()->whereIn('employee_id', $ids)
            ->whereDate('work_date', '>=', $this->from->toDateString())
            ->whereDate('work_date', '<=', $this->to->toDateString())
            ->get()->groupBy('employee_id');
        $attendances = Attendance::query()->whereIn('employee_id', $ids)
            ->whereDate('work_date', '>=', $this->from->toDateString())
            ->whereDate('work_date', '<=', $this->to->toDateString())
            ->whereNotNull('check_in_at')
            ->get()->groupBy('employee_id');

        return $employees->map(function (Employee $e) use ($schedules, $attendances, $lastCountedDay) {
            $sch = $schedules->get($e->id, collect());
            $att = $attendances->get($e->id, collect());
            $presentDates = $att->map(fn ($a) => $a->work_date->toDateString())->all();
            $workDays = $sch->whereNotNull('shift_id');
            $absent = $workDays->filter(fn ($s) => $s->work_date->lte($lastCountedDay)
                && $s->work_date->lt($this->now->copy()->startOfDay())
                && ! in_array($s->work_date->toDateString(), $presentDates, true))->count();

            return [
                $e->employee_number,
                $e->full_name,
                $e->department?->name,
                $e->position?->name,
                $e->primaryLocation?->name,
                $workDays->count(),
                $sch->whereNull('shift_id')->count(),
                $att->count(),
                $att->where('late_minutes', '>', 0)->count(),
                (int) $att->sum('late_minutes'),
                $att->where('early_leave_minutes', '>', 0)->count(),
                $att->whereNull('check_out_at')->count(),
                $absent,
                $att->filter(fn ($a) => ! empty($a->flags))->count(),
            ];
        })->values()->all();
    }

    public static function summaryHeadings(): array
    {
        return ['No. Karyawan', 'Nama', 'Departemen', 'Jabatan', 'Lokasi utama', 'Hari kerja terjadwal', 'Hari libur/off',
            'Hadir', 'Terlambat (kali)', 'Terlambat (menit)', 'Pulang cepat (kali)', 'Tidak absen pulang', 'Tidak hadir', 'Absen ditandai'];
    }

    /** @return array<int, array<int, mixed>> */
    public function detailRows(): array
    {
        return Attendance::query()
            ->with(['employee', 'shift', 'checkInLocation', 'checkOutLocation'])
            ->whereDate('work_date', '>=', $this->from->toDateString())
            ->whereDate('work_date', '<=', $this->to->toDateString())
            ->when($this->locationId, fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('primary_location_id', $this->locationId)))
            ->orderBy('work_date')->get()
            ->sortBy(fn ($a) => [$a->work_date->toDateString(), $a->employee?->employee_number])
            ->map(fn (Attendance $a) => [
                $a->work_date->format('d/m/Y'),
                $a->employee?->employee_number,
                $a->employee?->full_name,
                $a->shift?->label(),
                $a->check_in_at?->format('H:i'),
                $a->checkInLocation?->name,
                $a->check_in_distance_m,
                $a->check_out_at?->format('H:i'),
                $a->checkOutLocation?->name,
                $a->check_out_distance_m,
                $a->late_minutes,
                $a->early_leave_minutes,
                $a->statusLabel(),
                collect($a->flags ?? [])->map(fn ($f) => \App\Filament\Resources\Attendances\Tables\AttendancesTable::FLAG_LABELS[$f] ?? $f)->implode(', '),
            ])->values()->all();
    }

    public static function detailHeadings(): array
    {
        return ['Tanggal', 'No. Karyawan', 'Nama', 'Shift', 'Jam masuk', 'Lokasi masuk', 'Jarak masuk (m)',
            'Jam pulang', 'Lokasi pulang', 'Jarak pulang (m)', 'Terlambat (menit)', 'Pulang cepat (menit)', 'Status', 'Tanda'];
    }
}
