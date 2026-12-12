<?php

namespace App\Filament\Resources\WorkLocations\Tables;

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
                TextColumn::make('shifts_count')->label('Jumlah shift')->counts('shifts'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
