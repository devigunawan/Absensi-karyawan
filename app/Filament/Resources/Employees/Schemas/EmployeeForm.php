<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class EmployeeForm
{
    public const STATUSES = ['tetap' => 'Tetap', 'kontrak' => 'Kontrak', 'harian' => 'Harian', 'magang' => 'Magang'];

    /** Shift tetap: diisi sekali, jadwal harian dibuat otomatis. Dipakai juga di aksi massal. */
    public static function workPatternFields(bool $forBulk = false): array
    {
        return [
            Select::make('default_shift_id')->label('Shift tetap')
                ->options(fn ($get) => self::shiftOptionsFor($forBulk ? null : $get('primary_location_id')))
                ->placeholder($forBulk ? 'Pilih shift' : 'Tidak ada (jadwal diisi manual)')
                ->helperText('Jadwal harian dibuat otomatis 31 hari ke depan dari shift ini. Ubah per tanggal di menu Jadwal shift bila ada pengecualian.')
                ->required($forBulk)
                ->columnSpanFull(),
            CheckboxList::make('work_days')->label('Hari kerja')
                ->options(\App\Services\ScheduleGenerator::DAY_NAMES)
                ->default([1, 2, 3, 4, 5, 6])->columns(7)->required()
                ->helperText('Hari yang tidak dicentang dan tanggal di Kalender libur otomatis Off.')
                ->columnSpanFull(),
        ];
    }

    public static function shiftOptionsFor($locationId): array
    {
        return \App\Models\Shift::with('workLocation')
            ->when($locationId, fn ($q) => $q->where('work_location_id', $locationId))
            ->orderBy('work_location_id')->orderBy('start_time')->get()
            ->mapWithKeys(fn ($s) => [$s->id => ($locationId ? '' : $s->workLocation->name.' · ').$s->label()])->all();
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make('Data karyawan')->persistTabInQueryString()->tabs([
                    Tab::make('Kepegawaian')->columns(2)->schema([
                        TextInput::make('employee_number')->label('No. induk karyawan')->required()->unique(ignoreRecord: true)->maxLength(30),
                        TextInput::make('full_name')->label('Nama lengkap')->required()->maxLength(150),
                        Select::make('department_id')->label('Departemen')->relationship('department', 'name')->searchable()->preload()
                            ->createOptionForm([TextInput::make('name')->label('Nama departemen')->required()]),
                        Select::make('position_id')->label('Jabatan')->relationship('position', 'name')->searchable()->preload()
                            ->createOptionForm([TextInput::make('name')->label('Nama jabatan')->required()]),
                        Select::make('supervisor_id')->label('Atasan langsung')
                            ->relationship('supervisor', 'full_name', fn ($query, $record) => $query->when($record, fn ($q) => $q->whereKeyNot($record->id)))
                            ->searchable()->preload()
                            ->helperText('Atasan langsung menyetujui pengajuan karyawan ini.'),
                        Select::make('employment_status')->label('Status')->options(self::STATUSES)->default('tetap')->required()->live(),
                        DatePicker::make('join_date')->label('Tanggal masuk'),
                        DatePicker::make('contract_end_date')->label('Tanggal akhir kontrak')
                            ->visible(fn ($get) => in_array($get('employment_status'), ['kontrak', 'magang', 'harian'], true)),
                        Select::make('primary_location_id')->label('Lokasi kerja utama')->relationship('primaryLocation', 'name')->required()->preload()->live(),
                        Select::make('otherLocations')->label('Lokasi lain yang diizinkan')->relationship('otherLocations', 'name')->multiple()->preload(),
                        DatePicker::make('exit_date')->label('Tanggal keluar'),
                        Toggle::make('is_active')->label('Aktif')->default(true),
                    ]),
                    Tab::make('Jadwal kerja')->columns(2)->schema(self::workPatternFields()),
                    Tab::make('Pribadi')->columns(2)->schema([
                        TextInput::make('nik')->label('NIK KTP')->length(16)->numeric(),
                        TextInput::make('birth_place')->label('Tempat lahir'),
                        DatePicker::make('birth_date')->label('Tanggal lahir'),
                        Select::make('gender')->label('Jenis kelamin')->options(['L' => 'Laki-laki', 'P' => 'Perempuan']),
                        Select::make('religion')->label('Agama')->options(array_combine($r = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'], $r)),
                        Select::make('marital_status')->label('Status pernikahan')->options(array_combine($m = ['Belum menikah', 'Menikah', 'Cerai'], $m)),
                        TextInput::make('dependents')->label('Jumlah tanggungan')->integer()->minValue(0)->default(0),
                        Select::make('blood_type')->label('Golongan darah')->options(array_combine($b = ['A', 'B', 'AB', 'O'], $b)),
                        TextInput::make('phone')->label('No. HP')->tel(),
                        TextInput::make('email')->label('Email pribadi')->email(),
                        Textarea::make('address_ktp')->label('Alamat KTP')->rows(2),
                        Textarea::make('address_domicile')->label('Alamat domisili')->rows(2),
                        TextInput::make('emergency_name')->label('Kontak darurat: nama'),
                        TextInput::make('emergency_relation')->label('Kontak darurat: hubungan'),
                        TextInput::make('emergency_phone')->label('Kontak darurat: no. HP')->tel(),
                        TextInput::make('education_level')->label('Pendidikan terakhir'),
                        TextInput::make('education_major')->label('Jurusan'),
                        TextInput::make('education_institution')->label('Institusi'),
                    ]),
                    Tab::make('Pajak & BPJS')->columns(2)->schema([
                        TextInput::make('npwp')->label('NPWP')->helperText('NPWP pribadi kini bisa memakai NIK KTP.'),
                        Select::make('ptkp_status')->label('Status PTKP')->options(array_combine($p = ['TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'], $p)),
                        TextInput::make('bpjs_kesehatan')->label('No. BPJS Kesehatan'),
                        TextInput::make('bpjs_ketenagakerjaan')->label('No. BPJS Ketenagakerjaan'),
                    ]),
                    Tab::make('Rekening')->columns(3)->schema([
                        TextInput::make('bank_name')->label('Nama bank'),
                        TextInput::make('bank_account')->label('No. rekening'),
                        TextInput::make('bank_holder')->label('Nama pemilik rekening'),
                    ]),
                    Tab::make('Akun aplikasi')->columns(2)->schema([
                        TextInput::make('account_email')->label('Email login')->email()
                            ->required(fn ($operation) => $operation === 'create')
                            ->rules(fn ($record) => [Rule::unique('users', 'email')->ignore($record?->user_id)])
                            ->dehydrated(false)
                            ->afterStateHydrated(fn ($component, $record) => $component->state($record?->user?->email)),
                        TextInput::make('account_password')->label('Password')->password()->revealable()->minLength(8)
                            ->required(fn ($operation) => $operation === 'create')
                            ->helperText(fn ($operation) => $operation === 'edit' ? 'Kosongkan bila tidak diganti.' : null)
                            ->dehydrated(false),
                        Select::make('account_role')->label('Peran')
                            ->options([User::ROLE_KARYAWAN => 'Karyawan', User::ROLE_HR_ADMIN => 'HR Admin', User::ROLE_SUPER_ADMIN => 'Super Admin'])
                            ->default(User::ROLE_KARYAWAN)->required()
                            ->helperText('Karyawan yang punya bawahan otomatis bisa menyetujui pengajuan timnya.')
                            ->dehydrated(false)
                            ->afterStateHydrated(fn ($component, $record) => $component->state($record?->user?->role ?? User::ROLE_KARYAWAN)),
                        TextInput::make('device_id')->label('Perangkat terdaftar')->disabled()->dehydrated(false)
                            ->placeholder('Belum ada')->helperText('Terisi otomatis saat absen pertama.'),
                    ]),
                ]),
            ]);
    }
}
