<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Position;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\User;
use App\Models\WorkLocation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Data contoh untuk mencoba aplikasi. Password semua akun demo: "password".
 * Jangan dijalankan di server produksi.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin HR', 'email' => 'admin@contoh.test',
            'password' => Hash::make('password'), 'role' => User::ROLE_HR_ADMIN, 'is_active' => true,
        ]);

        $kantor = WorkLocation::create(['name' => 'Kantor Pusat', 'address' => 'Jakarta', 'latitude' => -6.2000000, 'longitude' => 106.8166667, 'radius_m' => 150]);
        $gudang = WorkLocation::create(['name' => 'Gudang Cikarang', 'address' => 'Cikarang', 'latitude' => -6.2850000, 'longitude' => 107.1700000, 'radius_m' => 200]);

        $shifts = [];
        foreach ([$kantor, $gudang] as $loc) {
            foreach ([['Pagi', '07:00', '15:00'], ['Siang', '15:00', '23:00'], ['Malam', '23:00', '07:00']] as [$n, $s, $e]) {
                $shifts[$loc->id][$n] = Shift::create(['work_location_id' => $loc->id, 'name' => $n, 'start_time' => $s, 'end_time' => $e]);
            }
        }

        $ops = Department::create(['name' => 'Operasional']);
        $hr = Department::create(['name' => 'HR & Umum']);
        $mgr = Position::create(['name' => 'Manajer']);
        $staf = Position::create(['name' => 'Staf']);

        $people = [
            ['K-0001', 'Rina Wulandari', 'rina@contoh.test', User::ROLE_KARYAWAN, $ops, $mgr, $kantor, null],
            ['K-0002', 'Budi Santoso', 'budi@contoh.test', User::ROLE_KARYAWAN, $ops, $staf, $kantor, 'K-0001'],
            ['K-0003', 'Sari Rahmawati', 'sari@contoh.test', User::ROLE_KARYAWAN, $ops, $staf, $gudang, 'K-0001'],
            ['K-0004', 'Agus Pratama', 'agus@contoh.test', User::ROLE_KARYAWAN, $hr, $staf, $kantor, 'K-0001'],
        ];
        $byNumber = [];
        foreach ($people as [$no, $name, $email, $role, $dept, $pos, $loc, $sup]) {
            $user = User::create(['name' => $name, 'email' => $email, 'password' => Hash::make('password'), 'role' => $role, 'is_active' => true]);
            $byNumber[$no] = Employee::create([
                'employee_number' => $no, 'full_name' => $name, 'email' => $email, 'user_id' => $user->id,
                'department_id' => $dept->id, 'position_id' => $pos->id, 'primary_location_id' => $loc->id,
                'supervisor_id' => $sup ? $byNumber[$sup]->id : null,
                'employment_status' => 'tetap', 'join_date' => '2024-01-02', 'is_active' => true,
            ]);
        }

        // Jadwal 7 hari ke depan: semua shift pagi di lokasi utamanya, Minggu libur.
        for ($d = 0; $d < 7; $d++) {
            $date = Carbon::today()->addDays($d);
            foreach ($byNumber as $emp) {
                Schedule::create([
                    'employee_id' => $emp->id, 'work_date' => $date->toDateString(),
                    'shift_id' => $date->isSunday() ? null : $shifts[$emp->primary_location_id]['Pagi']->id,
                ]);
            }
        }

        Holiday::create(['date' => '2026-12-25', 'name' => 'Hari Raya Natal', 'type' => 'nasional']);
        Holiday::create(['date' => '2026-12-24', 'name' => 'Cuti bersama Natal', 'type' => 'cuti_bersama']);
    }
}
