<?php

namespace Tests\Feature;

use App\Exceptions\AttendanceException;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\WorkLocation;
use App\Services\AttendanceService;
use App\Services\Geo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceServiceTest extends TestCase
{
    use RefreshDatabase;

    private const LAT = -6.2;
    private const LNG = 106.8166667;
    private const JPEG = "\xFF\xD8\xFF\xE0fake-jpeg";

    private AttendanceService $service;
    private WorkLocation $office;
    private WorkLocation $warehouse;
    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->service = new AttendanceService;

        $this->office = WorkLocation::create(['name' => 'Kantor Pusat', 'latitude' => self::LAT, 'longitude' => self::LNG, 'radius_m' => 150]);
        $this->warehouse = WorkLocation::create(['name' => 'Gudang', 'latitude' => -6.3, 'longitude' => 107.1, 'radius_m' => 200]);

        $this->employee = Employee::create([
            'employee_number' => 'K-0001',
            'full_name' => 'Budi Santoso',
            'primary_location_id' => $this->office->id,
        ]);
    }

    private function shift(string $name, string $start, string $end, ?WorkLocation $location = null): Shift
    {
        return Shift::create([
            'work_location_id' => ($location ?? $this->office)->id,
            'name' => $name,
            'start_time' => $start,
            'end_time' => $end,
            'late_tolerance_minutes' => 10,
            'checkin_open_minutes' => 60,
        ]);
    }

    private function schedule(string $date, Shift $shift): Schedule
    {
        return Schedule::create(['employee_id' => $this->employee->id, 'work_date' => $date, 'shift_id' => $shift->id]);
    }

    /** Titik sekian meter ke utara dari kantor. */
    private function north(float $meters): float
    {
        return self::LAT + $meters / 111320;
    }

    public function test_haversine_distance_is_accurate(): void
    {
        $this->assertEqualsWithDelta(45, Geo::distanceMeters(self::LAT, self::LNG, $this->north(45), self::LNG), 1);
    }

    public function test_check_in_inside_geofence_on_time(): void
    {
        $this->schedule('2026-12-14', $this->shift('Pagi', '07:00', '15:00'));

        $a = $this->service->checkIn($this->employee, $this->north(45), self::LNG, 12, self::JPEG, 'dev-1', Carbon::parse('2026-12-14 06:58'));

        $this->assertSame(0, $a->late_minutes);
        $this->assertSame($this->office->id, $a->check_in_location_id);
        $this->assertSame(45, $a->check_in_distance_m);
        Storage::disk('local')->assertExists($a->check_in_photo);
    }

    public function test_late_only_counted_after_tolerance(): void
    {
        $this->schedule('2026-12-14', $this->shift('Pagi', '07:00', '15:00'));
        $this->assertSame(0, $this->service->lateMinutes(Carbon::parse('2026-12-14 07:00'), Carbon::parse('2026-12-14 07:10'), 10));

        $a = $this->service->checkIn($this->employee, self::LAT, self::LNG, 10, self::JPEG, 'dev-1', Carbon::parse('2026-12-14 07:18'));
        $this->assertSame(18, $a->late_minutes);
    }

    public function test_check_in_outside_geofence_is_rejected_with_distance(): void
    {
        $this->schedule('2026-12-14', $this->shift('Pagi', '07:00', '15:00'));

        $this->expectException(AttendanceException::class);
        $this->expectExceptionMessage('Anda berada 350 m dari Kantor Pusat. Absen hanya bisa dalam radius 150 m.');
        $this->service->checkIn($this->employee, $this->north(350), self::LNG, 10, self::JPEG, 'dev-1', Carbon::parse('2026-12-14 06:55'));
    }

    public function test_check_in_too_early_is_rejected(): void
    {
        $this->schedule('2026-12-14', $this->shift('Pagi', '07:00', '15:00'));

        $this->expectException(AttendanceException::class);
        $this->service->checkIn($this->employee, self::LAT, self::LNG, 10, self::JPEG, 'dev-1', Carbon::parse('2026-12-14 05:30'));
    }

    public function test_poor_gps_accuracy_is_rejected(): void
    {
        $this->schedule('2026-12-14', $this->shift('Pagi', '07:00', '15:00'));

        $this->expectExceptionMessage('Sinyal GPS kurang akurat (150 m)');
        $this->service->checkIn($this->employee, self::LAT, self::LNG, 150, self::JPEG, 'dev-1', Carbon::parse('2026-12-14 06:55'));
    }

    public function test_night_shift_checkout_after_midnight_counts_for_start_date(): void
    {
        $this->schedule('2026-12-14', $this->shift('Malam', '23:00', '07:00'));

        $in = $this->service->checkIn($this->employee, self::LAT, self::LNG, 10, self::JPEG, 'dev-1', Carbon::parse('2026-12-14 22:50'));
        $out = $this->service->checkOut($this->employee, self::LAT, self::LNG, 10, self::JPEG, 'dev-1', Carbon::parse('2026-12-15 07:02'));

        $this->assertTrue($in->is($out));
        $this->assertSame('2026-12-14', $out->work_date->toDateString());
        $this->assertSame(0, $out->early_leave_minutes);
    }

    public function test_check_out_may_be_at_another_allowed_location(): void
    {
        $this->employee->otherLocations()->attach($this->warehouse->id);
        $this->schedule('2026-12-14', $this->shift('Pagi', '07:00', '15:00'));

        $this->service->checkIn($this->employee, self::LAT, self::LNG, 10, self::JPEG, 'dev-1', Carbon::parse('2026-12-14 06:55'));
        $out = $this->service->checkOut($this->employee, -6.3, 107.1, 10, self::JPEG, 'dev-1', Carbon::parse('2026-12-14 15:05'));

        $this->assertSame($this->office->id, $out->check_in_location_id);
        $this->assertSame($this->warehouse->id, $out->check_out_location_id);
    }

    public function test_early_leave_is_recorded(): void
    {
        $this->schedule('2026-12-14', $this->shift('Pagi', '07:00', '15:00'));
        $this->service->checkIn($this->employee, self::LAT, self::LNG, 10, self::JPEG, 'dev-1', Carbon::parse('2026-12-14 06:55'));

        $out = $this->service->checkOut($this->employee, self::LAT, self::LNG, 10, self::JPEG, 'dev-1', Carbon::parse('2026-12-14 14:30'));
        $this->assertSame(30, $out->early_leave_minutes);
    }

    public function test_account_is_bound_to_first_device(): void
    {
        $this->schedule('2026-12-14', $this->shift('Pagi', '07:00', '15:00'));
        $this->service->checkIn($this->employee, self::LAT, self::LNG, 10, self::JPEG, 'dev-1', Carbon::parse('2026-12-14 06:55'));

        $this->expectExceptionMessage('Akun Anda terdaftar di HP lain');
        $this->service->checkOut($this->employee->fresh(), self::LAT, self::LNG, 10, self::JPEG, 'dev-2', Carbon::parse('2026-12-14 15:00'));
    }

    public function test_double_check_in_is_rejected(): void
    {
        $this->schedule('2026-12-14', $this->shift('Pagi', '07:00', '15:00'));
        $this->service->checkIn($this->employee, self::LAT, self::LNG, 10, self::JPEG, 'dev-1', Carbon::parse('2026-12-14 06:55'));

        $this->expectExceptionMessage('Anda sudah absen masuk');
        $this->service->checkIn($this->employee->fresh(), self::LAT, self::LNG, 10, self::JPEG, 'dev-1', Carbon::parse('2026-12-14 07:05'));
    }

    public function test_impossible_location_jump_is_flagged(): void
    {
        $this->employee->otherLocations()->attach($this->warehouse->id);
        $this->schedule('2026-12-14', $this->shift('Pagi', '07:00', '15:00'));
        $this->service->checkIn($this->employee, self::LAT, self::LNG, 10, self::JPEG, 'dev-1', Carbon::parse('2026-12-14 06:55'));

        // ~33 km dalam 10 menit
        $out = $this->service->checkOut($this->employee->fresh(), -6.3, 107.1, 10, self::JPEG, 'dev-1', Carbon::parse('2026-12-14 07:05'));
        $this->assertContains('lompatan_lokasi', $out->flags);
    }

    public function test_non_jpeg_photo_is_rejected(): void
    {
        $this->schedule('2026-12-14', $this->shift('Pagi', '07:00', '15:00'));

        $this->expectExceptionMessage('Foto tidak valid');
        $this->service->checkIn($this->employee, self::LAT, self::LNG, 10, 'not-an-image', 'dev-1', Carbon::parse('2026-12-14 06:55'));
    }
}
