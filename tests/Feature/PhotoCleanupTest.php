<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_photos_are_deleted_and_recent_kept(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2026-12-12 01:30');
        $e = Employee::create(['employee_number' => 'K-1', 'full_name' => 'A']);
        Storage::disk('local')->put('absensi/old.jpg', 'x');
        Storage::disk('local')->put('absensi/new.jpg', 'x');
        $old = Attendance::create(['employee_id' => $e->id, 'work_date' => '2025-12-01', 'check_in_at' => '2025-12-01 07:00', 'check_in_photo' => 'absensi/old.jpg']);
        $new = Attendance::create(['employee_id' => $e->id, 'work_date' => '2026-01-05', 'check_in_at' => '2026-01-05 07:00', 'check_in_photo' => 'absensi/new.jpg']);

        $this->artisan('absensi:hapus-foto-lama')->assertSuccessful();

        Storage::disk('local')->assertMissing('absensi/old.jpg');
        Storage::disk('local')->assertExists('absensi/new.jpg');
        $this->assertNull($old->fresh()->check_in_photo);
        $this->assertNotNull($old->fresh()->check_in_at);
        $this->assertSame('absensi/new.jpg', $new->fresh()->check_in_photo);
        Carbon::setTestNow();
    }
}
