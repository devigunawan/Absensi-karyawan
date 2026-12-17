<?php

namespace Tests\Feature;

use App\Exports\AttendanceRecapExport;
use App\Filament\Pages\Reports;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\User;
use App\Services\AttendanceReport;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-14 06:00')); // Senin; seeder buat jadwal 14–20 Des
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_summary_counts_present_late_and_absent(): void
    {
        $budi = Employee::where('employee_number', 'K-0002')->first();
        Attendance::create(['employee_id' => $budi->id, 'work_date' => '2026-12-14', 'check_in_at' => '2026-12-14 07:25', 'check_out_at' => '2026-12-14 15:05', 'late_minutes' => 25]);
        Attendance::create(['employee_id' => $budi->id, 'work_date' => '2026-12-15', 'check_in_at' => '2026-12-15 06:55', 'late_minutes' => 0, 'flags' => ['koordinat_berulang']]);

        Carbon::setTestNow(Carbon::parse('2026-12-18 10:00')); // 14–17 sudah lewat
        $rows = collect(AttendanceReport::forMonth('2026-12')->summaryRows())->keyBy(0);

        $b = array_combine(AttendanceReport::summaryHeadings(), $rows['K-0002']);
        $this->assertSame(14, $b['Hari kerja terjadwal']); // 14–31 Des Senin–Sabtu, minus libur 24 & 25
        $this->assertSame(4, $b['Hari libur/off']); // Minggu 20 & 27, 24 & 25 Des
        $this->assertSame(2, $b['Hadir']);
        $this->assertSame(1, $b['Terlambat (kali)']);
        $this->assertSame(25, $b['Terlambat (menit)']);
        $this->assertSame(1, $b['Tidak absen pulang']);
        $this->assertSame(2, $b['Tidak hadir']); // 16 & 17 Des
        $this->assertSame(1, $b['Absen ditandai']);

        $detail = AttendanceReport::forMonth('2026-12')->detailRows();
        $this->assertCount(2, $detail);
        $this->assertSame('Koordinat persis sama berulang', $detail[1][13]);
    }

    public function test_location_filter(): void
    {
        $rows = AttendanceReport::forMonth('2026-12', 2)->summaryRows(); // Gudang
        $this->assertSame(['K-0003'], array_column($rows, 0));
    }

    public function test_admin_downloads_excel_from_report_page(): void
    {
        Excel::fake();
        $this->actingAs(User::where('email', 'admin@contoh.test')->first());
        $this->get('/admin/laporan')->assertOk()->assertSee('Rekap kehadiran bulanan');

        Livewire::test(Reports::class)
            ->callAction('attendanceRecap', ['month' => '2026-12', 'location' => null]);

        Excel::assertDownloaded('rekap-kehadiran-2026-12.xlsx', fn (AttendanceRecapExport $e) => count($e->sheets()) === 2);
    }

    public function test_real_xlsx_file_is_generated(): void
    {
        $path = Excel::raw(new AttendanceRecapExport(AttendanceReport::forMonth('2026-12')), \Maatwebsite\Excel\Excel::XLSX);
        $this->assertStringStartsWith('PK', $path);
    }

    public function test_supervisor_cannot_open_reports(): void
    {
        $this->actingAs(User::where('email', 'rina@contoh.test')->first());
        $this->get('/admin/laporan')->assertForbidden();
    }
}
