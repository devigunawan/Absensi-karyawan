<?php

namespace App\Filament\Concerns;

/** Menu ini hanya untuk HR Admin / Super Admin, tidak untuk atasan. */
trait AdminOnly
{
    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }
}
