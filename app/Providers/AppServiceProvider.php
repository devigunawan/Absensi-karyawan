<?php

namespace App\Providers;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TimePicker;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Tanggal di panel admin selalu tampil dd/mm/yyyy, tidak tergantung bahasa browser.
        DatePicker::configureUsing(fn (DatePicker $c) => $c->native(false)->displayFormat('d/m/Y'));
        DateTimePicker::configureUsing(fn (DateTimePicker $c) => $c->native(false)->displayFormat('d/m/Y H:i'));
        // TimePicker turunan DateTimePicker: tampilkan jam saja, format 24 jam.
        TimePicker::configureUsing(fn (TimePicker $c) => $c->native(false)->seconds(false)->displayFormat('H:i')->placeholder('07:00'));
    }
}
