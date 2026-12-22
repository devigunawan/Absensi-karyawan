<?php

namespace App\Filament\Resources\WorkLocations\Pages;

use App\Filament\Resources\Shifts\ShiftResource;
use App\Filament\Resources\WorkLocations\WorkLocationResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateWorkLocation extends CreateRecord
{
    protected static string $resource = WorkLocationResource::class;

    /** Jam shift diatur di menu Shift, jadi arahkan admin ke sana setelah lokasi dibuat. */
    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()->success()
            ->title('Lokasi disimpan')
            ->body('Lanjutkan dengan menambah jam shift untuk lokasi ini.')
            ->actions([Action::make('shift')->label('Tambah shift')->button()->url(ShiftResource::getUrl())]);
    }
}
