<?php

namespace App\Filament\Resources\WorkLocations\Tables;

use App\Filament\Resources\Shifts\ShiftResource;
use App\Models\WorkLocation;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WorkLocationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Lokasi')->searchable()->weight('bold'),
                TextColumn::make('address')->label('Alamat')->limit(40),
                TextColumn::make('radius_m')->label('Radius')->suffix(' m')->sortable(),
                TextColumn::make('shifts_count')->label('Shift')->counts('shifts')->suffix(' shift')->color('primary')
                    ->url(fn (WorkLocation $record) => ShiftResource::getUrl('index', ['filters' => ['work_location_id' => ['value' => $record->id]]])),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
