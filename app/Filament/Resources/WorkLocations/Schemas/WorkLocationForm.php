<?php

namespace App\Filament\Resources\WorkLocations\Schemas;

use App\Models\WorkLocation;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WorkLocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Lokasi')->columnSpanFull()
                    ->description('Salin koordinat dari Google Maps (klik kanan pada titik lokasi, lalu klik angka koordinatnya).')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label('Nama lokasi')->required()->maxLength(100),
                        TextInput::make('address')->label('Alamat')->maxLength(255),
                        TextInput::make('latitude')->label('Latitude')->required()->numeric()->minValue(-90)->maxValue(90)->placeholder('-6.2000000'),
                        TextInput::make('longitude')->label('Longitude')->required()->numeric()->minValue(-180)->maxValue(180)->placeholder('106.8166667'),
                        TextInput::make('radius_m')
                            ->label('Radius geofence (meter)')
                            ->required()
                            ->integer()
                            ->minValue(WorkLocation::MIN_RADIUS)
                            ->maxValue(WorkLocation::MAX_RADIUS)
                            ->default(100)
                            ->helperText('Antara 100 dan 250 meter.'),
                        Toggle::make('is_active')->label('Aktif')->default(true),
                    ]),
                Section::make('Jam shift di lokasi ini')->columnSpanFull()
                    ->description('Isi jam dengan format 24 jam, misalnya 07:00, 15:00, 23:00.')
                    ->schema([
                        Repeater::make('shifts')
                            ->relationship()
                            ->hiddenLabel()
                            ->columns(['default' => 1, 'sm' => 3])
                            ->itemLabel(fn (array $state) => $state['name'] ?? 'Shift baru')
                            ->collapsible()
                            ->defaultItems(0)
                            ->addActionLabel('Tambah shift')
                            ->schema([
                                TextInput::make('name')->label('Nama shift')->required()->placeholder('Pagi')->live(onBlur: true),
                                TimePicker::make('start_time')->label('Jam mulai')->required(),
                                TimePicker::make('end_time')->label('Jam selesai')->required()->helperText('Boleh lewat tengah malam'),
                                TextInput::make('late_tolerance_minutes')->label('Toleransi terlambat')->suffix('menit')->integer()->minValue(0)->default(10)->required(),
                                TextInput::make('checkin_open_minutes')->label('Absen dibuka sebelum mulai')->suffix('menit')->integer()->minValue(0)->default(60)->required(),
                            ]),
                    ]),
            ]);
    }
}
