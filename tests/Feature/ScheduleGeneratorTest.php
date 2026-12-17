<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\WorkLocation;
use App\Services\ScheduleGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ScheduleGeneratorTest extends TestCase
{
    use RefreshDatabase;

    private Employee $e;
    private Shift $pagi;
    private Shift $siang;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 08:00'); // Senin
        $loc = WorkLocation::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_m' => 150]);
        $this->pagi = Shift::create(['work_location_id' => $loc->id, 'name' => 'Pagi', 'start_time' => '07:00', 'end_time' => '15:00']);
        $this->siang = Shift::create(['work_location_id' => $loc->id, 'name' => 'Siang', 'start_time' => '15:00', 'end_time' => '23:00']);
        $this->e = Employee::create(['employee_number' => 'K-1', 'full_name' => 'A', 'primary_location_id' => $loc->id,
            'default_shift_id' => $this->pagi->id, 'work_days' => [1, 2, 3, 4, 5]]);
        Holiday::create(['date' => '2026-12-25', 'name' => 'Natal', 'type' => 'nasional']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function shiftOn(string $date): ?int
    {
        return Schedule::where('employee_id', $this->e->id)->whereDate('work_date', $date)->value('shift_id');
    }

    public function test_generates_31_days_with_weekends_and_holidays_off(): void
    {
        $this->assertSame(31, (new ScheduleGenerator)->generate($this->e));
        $this->assertSame($this->pagi->id, $this->shiftOn('2026-12-14'));
        $this->assertSame($this->pagi->id, $this->shiftOn('2026-12-19')); // Sabtu tetap kerja
        $this->assertNull($this->shiftOn('2026-12-25')); // Natal
        $this->assertSame(0, (new ScheduleGenerator)->generate($this->e)); // tidak dobel
    }

    public function test_manual_change_is_kept_when_pattern_changes(): void
    {
        $g = new ScheduleGenerator;
        $g->generate($this->e);
        Schedule::where('employee_id', $this->e->id)->whereDate('work_date', '2026-12-16')->first()->update(['shift_id' => $this->siang->id]);

        $this->e->update(['default_shift_id' => $this->siang->id, 'work_days' => [1, 2, 3, 4, 5, 6]]);
        $g->regenerate($this->e);
        $this->e->update(['default_shift_id' => $this->pagi->id]);
        $g->regenerate($this->e);

        $this->assertSame($this->siang->id, $this->shiftOn('2026-12-16')); // manual tetap
        $this->assertSame($this->pagi->id, $this->shiftOn('2026-12-19')); // Sabtu sekarang kerja
    }

    public function test_new_holiday_turns_auto_schedule_off(): void
    {
        (new ScheduleGenerator)->generate($this->e);
        Holiday::create(['date' => '2026-12-17', 'name' => 'Libur perusahaan', 'type' => 'perusahaan']);
        $this->assertNull($this->shiftOn('2026-12-17'));
    }
}
