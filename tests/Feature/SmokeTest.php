<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-14 06:55')); // Senin, sebelum shift pagi
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_pages_render(): void
    {
        $this->actingAs(User::where('email', 'admin@contoh.test')->first());
        foreach (['/admin', '/admin/work-locations', '/admin/work-locations/create', '/admin/work-locations/1/edit',
            '/admin/employees', '/admin/employees/create', '/admin/employees/1/edit', '/admin/schedules',
            '/admin/schedules/create', '/admin/attendances', '/admin/holidays', '/admin/holidays/create'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_plain_employee_cannot_open_admin(): void
    {
        $this->actingAs(User::where('email', 'budi@contoh.test')->first());
        $this->get('/admin')->assertForbidden();
    }

    public function test_supervisor_can_open_admin(): void
    {
        $this->actingAs(User::where('email', 'rina@contoh.test')->first());
        $this->get('/admin')->assertOk();
    }

    public function test_employee_login_and_check_in_flow(): void
    {
        $this->get('/masuk')->assertOk();
        $this->post('/masuk', ['email' => 'budi@contoh.test', 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticated();

        $this->get('/app')->assertOk()->assertSee('Budi');
        $this->get('/app/absen/masuk')->assertOk();
        $this->get('/app/riwayat')->assertOk();
        $this->get('/app/profil')->assertOk();

        $this->postJson('/app/absen/cek', ['lat' => -6.2003, 'lng' => 106.8166667, 'accuracy' => 10])->assertOk();

        $photo = UploadedFile::fake()->createWithContent('selfie.jpg', "\xFF\xD8\xFF\xE0".str_repeat('x', 100));
        $this->post('/app/absen/masuk', [
            'lat' => -6.2003, 'lng' => 106.8166667, 'accuracy' => 10,
            'device_id' => 'uuid-hp-budi', 'photo' => $photo,
        ], ['Accept' => 'application/json'])->assertOk();

        $emp = Employee::where('employee_number', 'K-0002')->first();
        $this->assertSame('uuid-hp-budi', $emp->fresh()->device_id);
        $this->assertNotNull($emp->attendances()->first()?->check_in_at);
    }

    public function test_check_in_outside_geofence_returns_message(): void
    {
        $this->actingAs(User::where('email', 'budi@contoh.test')->first());
        $photo = UploadedFile::fake()->createWithContent('selfie.jpg', "\xFF\xD8\xFF\xE0xx");
        $this->post('/app/absen/masuk', [
            'lat' => -6.21, 'lng' => 106.8166667, 'accuracy' => 10,
            'device_id' => 'uuid', 'photo' => $photo,
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonFragment(['message' => 'Anda berada 1112 m dari Kantor Pusat. Absen hanya bisa dalam radius 150 m.']);
    }

    public function test_admin_cannot_use_employee_app_without_employee_record(): void
    {
        $this->actingAs(User::where('email', 'admin@contoh.test')->first());
        $this->get('/app')->assertRedirect();
    }

    public function test_dashboard_counts_and_supervisor_scope(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 08:00'));
        $budi = Employee::where('employee_number', 'K-0002')->first();
        \App\Models\Attendance::create(['employee_id' => $budi->id, 'work_date' => '2026-12-14', 'check_in_at' => '2026-12-14 07:20:00', 'late_minutes' => 20]);

        $all = (new \App\Services\TodaySummary)->counts();
        $this->assertSame(['scheduled' => 4, 'present' => 1, 'late' => 1, 'absent' => 3, 'flagged' => 0], $all);

        $this->actingAs(User::where('email', 'rina@contoh.test')->first());
        $this->get('/admin')->assertOk()->assertSee('Kehadiran hari ini');
        $this->get('/admin/attendances')->assertOk();
        $this->get('/admin/employees')->assertForbidden();
        $this->get('/admin/work-locations')->assertForbidden();
    }

    public function test_home_hides_check_in_after_shift_ended(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 17:00'));
        $this->actingAs(User::where('email', 'budi@contoh.test')->first());
        $this->get('/app')->assertOk()->assertSee('Waktu absen untuk shift ini sudah lewat')->assertDontSee('Absen Masuk<small>', false);
    }
}
