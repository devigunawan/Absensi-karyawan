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
                Section::make('Lokasi')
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
                Section::make('Jam shift di lokasi ini')
                    ->schema([
                        Repeater::make('shifts')
                            ->relationship()
                            ->hiddenLabel()
                            ->columns(5)
                            ->defaultItems(0)
                            ->addActionLabel('Tambah shift')
                            ->schema([
                                TextInput::make('name')->label('Nama shift')->required()->placeholder('Pagi'),
                                TimePicker::make('start_time')->label('Mulai')->required()->seconds(false),
                                TimePicker::make('end_time')->label('Selesai')->required()->seconds(false)->helperText('Boleh melewati tengah malam'),
                                TextInput::make('late_tolerance_minutes')->label('Toleransi terlambat (menit)')->integer()->minValue(0)->default(10)->required(),
                                TextInput::make('checkin_open_minutes')->label('Absen dibuka (menit sebelum)')->integer()->minValue(0)->default(60)->required(),
                            ]),
                    ]),
            ]);
    }
}
