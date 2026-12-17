<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployee extends CreateRecord
{
    use SyncsEmployeeAccount;

    protected static string $resource = EmployeeResource::class;

    protected function afterCreate(): void
    {
        $this->syncAccount($this->record);
        app(\App\Services\ScheduleGenerator::class)->regenerate($this->record);
    }
}
