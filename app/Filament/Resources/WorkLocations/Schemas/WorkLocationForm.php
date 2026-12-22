<?php

namespace App\Filament\Resources\WorkLocations\Schemas;

use App\Models\WorkLocation;
use Filament\Forms\Components\TextInput;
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
            ]);
    }
}
