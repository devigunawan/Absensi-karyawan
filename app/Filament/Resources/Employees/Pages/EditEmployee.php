<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEmployee extends EditRecord
{
    use SyncsEmployeeAccount;

    protected static string $resource = EmployeeResource::class;

    protected function afterSave(): void
    {
        $this->syncAccount($this->record);
        app(\App\Services\ScheduleGenerator::class)->regenerate($this->record);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('resetDevice')
                ->label('Reset perangkat HP')
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('Karyawan bisa absen dari HP baru setelah ini. HP lama tidak bisa dipakai lagi.')
                ->visible(fn () => filled($this->record->device_id))
                ->action(function () {
                    $this->record->forceFill(['device_id' => null])->save();
                    $this->refreshFormData(['device_id']);
                }),
            DeleteAction::make(),
        ];
    }
}
