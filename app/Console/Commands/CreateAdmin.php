<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/** Membuat akun admin pertama di server: php artisan absensi:admin */
class CreateAdmin extends Command
{
    protected $signature = 'absensi:admin {--super : Jadikan Super Admin}';

    protected $description = 'Buat akun HR Admin / Super Admin untuk panel admin';

    public function handle(): int
    {
        $name = text('Nama', required: true);
        $email = text('Email', required: true, validate: fn ($v) => filter_var($v, FILTER_VALIDATE_EMAIL) ? (User::where('email', $v)->exists() ? 'Email sudah dipakai.' : null) : 'Email tidak valid.');
        $pass = password('Password (min. 8 karakter)', required: true, validate: fn ($v) => strlen($v) < 8 ? 'Minimal 8 karakter.' : null);

        User::create([
            'name' => $name, 'email' => $email, 'password' => $pass, 'is_active' => true,
            'role' => $this->option('super') ? User::ROLE_SUPER_ADMIN : User::ROLE_HR_ADMIN,
        ]);

        $this->info("Akun admin dibuat. Login di ".url('/admin'));

        return self::SUCCESS;
    }
}
