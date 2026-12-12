<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Models\Employee;
use App\Models\User;

/** Membuat atau memperbarui akun login milik karyawan dari isian tab "Akun aplikasi". */
trait SyncsEmployeeAccount
{
    protected function syncAccount(Employee $employee): void
    {
        $state = $this->form->getRawState();
        $user = $employee->user ?? new User;
        $user->name = $employee->full_name;
        $user->email = $state['account_email'] ?: $user->email;
        $user->role = $state['account_role'] ?? User::ROLE_KARYAWAN;
        $user->is_active = $employee->is_active;
        if (! empty($state['account_password'])) {
            $user->password = $state['account_password'];
        }
        if ($user->email && ($user->exists || $user->password)) {
            $user->save();
            if ($employee->user_id !== $user->id) {
                $employee->forceFill(['user_id' => $user->id])->save();
            }
        }
    }
}
