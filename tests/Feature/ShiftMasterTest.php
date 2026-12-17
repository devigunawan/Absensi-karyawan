<?php

namespace Tests\Feature;

use App\Filament\Resources\Shifts\Pages\ManageShifts;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ShiftMasterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('email', 'admin@contoh.test')->first());
    }

    public function test_page_lists_shifts(): void
    {
        $this->get('/admin/shifts')->assertOk()->assertSee('Master shift')->assertSee('Gudang Cikarang');
    }

    public function test_create_and_duplicate_name_rejected(): void
    {
        Livewire::test(ManageShifts::class)
            ->callAction('create', ['work_location_id' => 1, 'name' => 'Middle', 'start_time' => '10:00', 'end_time' => '18:00', 'late_tolerance_minutes' => 5, 'checkin_open_minutes' => 30])
            ->assertHasNoActionErrors();
        $this->assertDatabaseHas('shifts', ['name' => 'Middle', 'work_location_id' => 1]);

        Livewire::test(ManageShifts::class)
            ->callAction('create', ['work_location_id' => 1, 'name' => 'Pagi', 'start_time' => '07:00', 'end_time' => '15:00', 'late_tolerance_minutes' => 10, 'checkin_open_minutes' => 60])
            ->assertHasActionErrors(['name' => 'unique']);
    }

    public function test_used_shift_cannot_be_deleted(): void
    {
        $used = Shift::where('name', 'Pagi')->first();
        Livewire::test(ManageShifts::class)->callTableAction('delete', $used);
        $this->assertModelExists($used);

        $unused = Shift::where('name', 'Malam')->first();
        Livewire::test(ManageShifts::class)->callTableAction('delete', $unused);
        $this->assertModelMissing($unused);
    }

    public function test_supervisor_cannot_open(): void
    {
        $this->actingAs(User::where('email', 'rina@contoh.test')->first());
        $this->get('/admin/shifts')->assertForbidden();
    }

    public function test_schedule_bulk_fill_and_copy_week(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-14 08:00');
        $siang = Shift::where('name', 'Siang')->where('work_location_id', 1)->first();
        Livewire::test(\App\Filament\Resources\Schedules\Pages\ListSchedules::class)
            ->callTableAction('bulkFill', data: ['employees' => [2], 'from' => '2026-12-21', 'until' => '2026-12-23', 'shift_id' => $siang->id])
            ->assertHasNoTableActionErrors();
        $rows = \App\Models\Schedule::where('employee_id', 2)->whereDate('work_date', '>=', '2026-12-21')->whereDate('work_date', '<=', '2026-12-23')->get();
        $this->assertCount(3, $rows);
        $this->assertTrue($rows->every(fn ($r) => $r->shift_id === $siang->id && ! $r->is_auto));

        Livewire::test(\App\Filament\Resources\Schedules\Pages\ListSchedules::class)
            ->callTableAction('copyWeek', data: ['week' => '2026-12-28'])
            ->assertHasNoTableActionErrors();
        $this->assertSame($siang->id, \App\Models\Schedule::where('employee_id', 2)->whereDate('work_date', '2026-12-28')->value('shift_id'));
        \Illuminate\Support\Carbon::setTestNow();
    }

    public function test_create_schedule_on_auto_date_replaces_it(): void
    {
        $date = now()->addDays(2)->toDateString();
        $siang = Shift::where('name', 'Siang')->where('work_location_id', 1)->first();
        Livewire::test(\App\Filament\Resources\Schedules\Pages\CreateSchedule::class)
            ->fillForm(['employee_id' => 2, 'work_date' => $date, 'shift_id' => $siang->id])
            ->call('create')->assertHasNoFormErrors();
        $rows = \App\Models\Schedule::where('employee_id', 2)->whereDate('work_date', $date)->get();
        $this->assertCount(1, $rows);
        $this->assertSame($siang->id, $rows[0]->shift_id);
    }
}
