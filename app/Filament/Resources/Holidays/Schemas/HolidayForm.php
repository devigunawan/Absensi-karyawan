<?php

namespace App\Filament\Resources\Holidays\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class HolidayForm
{
    public const TYPES = [
        'nasional' => 'Libur nasional',
        'cuti_bersama' => 'Cuti bersama',
        'perusahaan' => 'Libur perusahaan',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('date')->label('Tanggal')->required()->unique(ignoreRecord: true),
                TextInput::make('name')->label('Nama hari libur')->required(),
                Select::make('type')->label('Jenis')->options(self::TYPES)->default('nasional')->required()
                    ->helperText('Cuti bersama tidak memotong cuti tahunan karyawan.'),
            ]);
    }
}
