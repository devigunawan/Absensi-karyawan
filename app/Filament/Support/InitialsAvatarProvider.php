<?php

namespace App\Filament\Support;

use App\Models\CompanySetting;
use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

/**
 * Avatar inisial dibuat di server sendiri (SVG data URI), supaya nama karyawan
 * tidak dikirim ke layanan avatar pihak ketiga.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model $record): string
    {
        $initials = collect(preg_split('/\s+/', trim(Filament::getNameForDefaultAvatar($record))))
            ->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
        $initials = htmlspecialchars($initials, ENT_QUOTES);

        $color = CompanySetting::current()->color();

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="'.$color->base().'"/>'
            .'<text x="50%" y="50%" dy=".35em" text-anchor="middle" font-family="Arial,sans-serif" font-size="26" font-weight="600" fill="'.$color->on().'">'.$initials.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
