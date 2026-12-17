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
}
