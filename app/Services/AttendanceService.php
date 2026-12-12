<?php

namespace App\Services;

use App\Exceptions\AttendanceException;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\WorkLocation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttendanceService
{
    /** Akurasi GPS terburuk yang masih diterima (meter). */
    public const MAX_ACCURACY_M = 100;

    /** Batas waktu absen pulang setelah shift selesai (jam). Lewat dari ini dianggap tidak absen pulang. */
    public const CHECKOUT_GRACE_HOURS = 4;

    /** Kecepatan perpindahan yang dianggap tidak masuk akal (km/jam). */
    public const SUSPICIOUS_SPEED_KMH = 150;

    /**
     * Shift yang sedang bisa diabsen sekarang, beserta jam mulai dan selesainya.
     * Memeriksa jadwal kemarin juga, supaya shift malam yang melewati tengah malam tetap ketemu.
     *
     * @return array{schedule: Schedule, start: Carbon, end: Carbon}|null
     */
    public function activeShift(Employee $employee, Carbon $now, bool $forCheckout = false): ?array
    {
        $schedules = Schedule::with('shift')
            ->where('employee_id', $employee->id)
            ->whereDate('work_date', '>=', $now->copy()->subDay()->toDateString())
            ->whereDate('work_date', '<=', $now->toDateString())
            ->whereNotNull('shift_id')
            ->orderBy('work_date')
            ->get();

        foreach ($schedules as $schedule) {
            [$start, $end] = $this->shiftWindow($schedule);
            $opens = $start->copy()->subMinutes($schedule->shift->checkin_open_minutes);
            $closes = $forCheckout ? $end->copy()->addHours(self::CHECKOUT_GRACE_HOURS) : $end;

            if ($now->betweenIncluded($opens, $closes)) {
                return ['schedule' => $schedule, 'start' => $start, 'end' => $end];
            }
        }

        return null;
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public function shiftWindow(Schedule $schedule): array
    {
        $date = $schedule->work_date->toDateString();
        $start = Carbon::parse($date.' '.$schedule->shift->start_time);
        $end = Carbon::parse($date.' '.$schedule->shift->end_time);
        if ($schedule->shift->crossesMidnight()) {
            $end->addDay();
        }

        return [$start, $end];
    }

    /**
     * Lokasi terdekat yang diizinkan, dan apakah posisi berada di dalam radiusnya.
     *
     * @return array{location: WorkLocation|null, distance: float|null, inside: bool}
     */
    public function nearestLocation(Employee $employee, float $lat, float $lng): array
    {
        $best = ['location' => null, 'distance' => null, 'inside' => false];

        foreach ($employee->allowedLocations() as $location) {
            $distance = Geo::distanceMeters($lat, $lng, $location->latitude, $location->longitude);
            $inside = $distance <= $location->radius_m;

            // Utamakan lokasi yang posisinya di dalam radius, lalu yang paling dekat.
            if ($best['location'] === null
                || ($inside && ! $best['inside'])
                || ($inside === $best['inside'] && $distance < $best['distance'])) {
                $best = ['location' => $location, 'distance' => $distance, 'inside' => $inside];
            }
        }

        return $best;
    }

    public function lateMinutes(Carbon $start, Carbon $checkIn, int $tolerance): int
    {
        $late = (int) floor($start->diffInMinutes($checkIn, false));

        return $late > $tolerance ? $late : 0;
    }

    public function checkIn(Employee $employee, float $lat, float $lng, int $accuracy, string $photoJpeg, ?string $deviceId, ?Carbon $now = null): Attendance
    {
        $now ??= Carbon::now();
        $this->guardDevice($employee, $deviceId);
        $this->guardAccuracy($accuracy);

        $active = $this->activeShift($employee, $now);
        if (! $active) {
            throw new AttendanceException('Tidak ada shift yang bisa diabsen sekarang. Absen masuk dibuka 60 menit sebelum shift dimulai.');
        }

        $schedule = $active['schedule'];
        $existing = Attendance::where('employee_id', $employee->id)->whereDate('work_date', $schedule->work_date)->first();
        if ($existing?->check_in_at) {
            throw new AttendanceException('Anda sudah absen masuk untuk shift ini pada '.$existing->check_in_at->format('H.i').'.');
        }

        $place = $this->guardInsideGeofence($employee, $lat, $lng);

        $attendance = $existing ?? new Attendance([
            'employee_id' => $employee->id,
            'work_date' => $schedule->work_date,
        ]);

        $attendance->fill([
            'schedule_id' => $schedule->id,
            'shift_id' => $schedule->shift_id,
            'check_in_at' => $now,
            'check_in_lat' => $lat,
            'check_in_lng' => $lng,
            'check_in_accuracy_m' => $accuracy,
            'check_in_distance_m' => (int) round($place['distance']),
            'check_in_location_id' => $place['location']->id,
            'check_in_photo' => $this->storePhoto($photoJpeg, $employee, $schedule->work_date->toDateString(), 'masuk'),
            'late_minutes' => $this->lateMinutes($active['start'], $now, $schedule->shift->late_tolerance_minutes),
            'device_id' => $deviceId,
            'flags' => $this->suspiciousFlags($employee, $lat, $lng, $accuracy, $now),
        ]);
        $attendance->save();

        return $attendance;
    }

    public function checkOut(Employee $employee, float $lat, float $lng, int $accuracy, string $photoJpeg, ?string $deviceId, ?Carbon $now = null): Attendance
    {
        $now ??= Carbon::now();
        $this->guardDevice($employee, $deviceId);
        $this->guardAccuracy($accuracy);

        $active = $this->activeShift($employee, $now, forCheckout: true);
        $attendance = $active
            ? Attendance::where('employee_id', $employee->id)->whereDate('work_date', $active['schedule']->work_date)->first()
            : null;

        if (! $attendance?->check_in_at) {
            throw new AttendanceException('Belum ada absen masuk untuk shift ini.');
        }
        if ($attendance->check_out_at) {
            throw new AttendanceException('Anda sudah absen pulang pada '.$attendance->check_out_at->format('H.i').'.');
        }

        // Absen pulang boleh di lokasi lain, asalkan lokasi yang diizinkan.
        $place = $this->guardInsideGeofence($employee, $lat, $lng);
        $flags = array_values(array_unique(array_merge($attendance->flags ?? [], $this->suspiciousFlags($employee, $lat, $lng, $accuracy, $now))));

        $attendance->fill([
            'check_out_at' => $now,
            'check_out_lat' => $lat,
            'check_out_lng' => $lng,
            'check_out_accuracy_m' => $accuracy,
            'check_out_distance_m' => (int) round($place['distance']),
            'check_out_location_id' => $place['location']->id,
            'check_out_photo' => $this->storePhoto($photoJpeg, $employee, $attendance->work_date->toDateString(), 'pulang'),
            'early_leave_minutes' => $now->lt($active['end']) ? (int) $now->diffInMinutes($active['end']) : 0,
            'flags' => $flags ?: null,
        ]);
        $attendance->save();

        return $attendance;
    }

    private function guardDevice(Employee $employee, ?string $deviceId): void
    {
        if (! $deviceId) {
            throw new AttendanceException('Perangkat tidak dikenali. Muat ulang aplikasi lalu coba lagi.');
        }
        if ($employee->device_id === null) {
            $employee->forceFill(['device_id' => $deviceId])->save();

            return;
        }
        if (! hash_equals($employee->device_id, $deviceId)) {
            throw new AttendanceException('Akun Anda terdaftar di HP lain. Hubungi HR untuk mengganti perangkat.');
        }
    }

    private function guardAccuracy(int $accuracy): void
    {
        if ($accuracy > self::MAX_ACCURACY_M) {
            throw new AttendanceException("Sinyal GPS kurang akurat ({$accuracy} m). Tunggu sebentar di tempat terbuka lalu coba lagi.");
        }
    }

    /** @return array{location: WorkLocation, distance: float, inside: bool} */
    private function guardInsideGeofence(Employee $employee, float $lat, float $lng): array
    {
        $place = $this->nearestLocation($employee, $lat, $lng);
        if (! $place['location']) {
            throw new AttendanceException('Anda belum punya lokasi kerja. Hubungi HR.');
        }
        if (! $place['inside']) {
            throw new AttendanceException(sprintf(
                'Anda berada %d m dari %s. Absen hanya bisa dalam radius %d m.',
                round($place['distance']), $place['location']->name, $place['location']->radius_m
            ));
        }

        return $place;
    }

    /** @return list<string> */
    public function suspiciousFlags(Employee $employee, float $lat, float $lng, int $accuracy, Carbon $now): array
    {
        $flags = [];
        if ($accuracy < 1) {
            $flags[] = 'akurasi_tidak_wajar';
        }

        $recent = Attendance::where('employee_id', $employee->id)
            ->whereNotNull('check_in_at')
            ->latest('check_in_at')
            ->limit(3)
            ->get();

        $sameSpot = $recent->count() >= 2 && $recent->every(
            fn (Attendance $a) => round($a->check_in_lat, 7) === round($lat, 7) && round($a->check_in_lng, 7) === round($lng, 7)
        );
        if ($sameSpot) {
            $flags[] = 'koordinat_berulang';
        }

        $last = $recent->first();
        if ($last) {
            [$prevAt, $prevLat, $prevLng] = $last->check_out_at
                ? [$last->check_out_at, $last->check_out_lat, $last->check_out_lng]
                : [$last->check_in_at, $last->check_in_lat, $last->check_in_lng];
            $hours = max($prevAt->diffInSeconds($now) / 3600, 1 / 60);
            $km = Geo::distanceMeters($prevLat, $prevLng, $lat, $lng) / 1000;
            if ($prevAt->lt($now) && $km / $hours > self::SUSPICIOUS_SPEED_KMH && $km > 1) {
                $flags[] = 'lompatan_lokasi';
            }
        }

        return $flags;
    }

    private function storePhoto(string $jpeg, Employee $employee, string $date, string $kind): string
    {
        if (strlen($jpeg) > 3 * 1024 * 1024 || ! str_starts_with($jpeg, "\xFF\xD8")) {
            throw new AttendanceException('Foto tidak valid. Ambil ulang foto selfie.');
        }
        $path = sprintf('absensi/%s/%d-%s-%s-%s.jpg', substr($date, 0, 7), $employee->id, $date, $kind, Str::random(8));
        Storage::disk('local')->put($path, $jpeg);

        return $path;
    }
}
