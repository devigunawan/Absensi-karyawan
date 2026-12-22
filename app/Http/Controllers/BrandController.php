<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Logo, ikon layar utama HP, dan manifest PWA sesuai pengaturan perusahaan. */
class BrandController extends Controller
{
    private const CACHE = 'public, max-age=604800';

    public function logo(): StreamedResponse
    {
        $company = CompanySetting::current();
        abort_unless($company->hasLogo(), 404);

        return Storage::disk(CompanySetting::LOGO_DISK)->response($company->logo_path, headers: ['Cache-Control' => self::CACHE]);
    }

    /** Ikon persegi berlatar putih dengan logo di tengah; ikon jam bawaan bila belum ada logo. */
    public function icon(int $size): Response
    {
        $company = CompanySetting::current();
        $source = $company->hasLogo()
            ? @imagecreatefromstring(Storage::disk(CompanySetting::LOGO_DISK)->get($company->logo_path))
            : false;

        $png = $source ? $this->squareIcon($source, $size) : file_get_contents(public_path("icons/icon-{$size}.png"));

        return response($png, 200, ['Content-Type' => 'image/png', 'Cache-Control' => self::CACHE]);
    }

    public function manifest(): JsonResponse
    {
        $company = CompanySetting::current();
        $icons = [];
        foreach ([192, 512] as $size) {
            foreach (['any', 'maskable'] as $purpose) {
                $icons[] = ['src' => $company->iconUrl($size), 'sizes' => "{$size}x{$size}", 'type' => 'image/png', 'purpose' => $purpose];
            }
        }

        return response()->json([
            'id' => '/app',
            'name' => $company->name,
            'short_name' => $company->name,
            'start_url' => '/app',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => '#ffffff',
            'lang' => 'id',
            'icons' => $icons,
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'no-cache'], JSON_UNESCAPED_SLASHES);
    }

    private function squareIcon(\GdImage $source, int $size): string
    {
        $canvas = imagecreatetruecolor($size, $size);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));

        // Sisakan tepi supaya logo tidak terpotong saat HP membulatkan ikon.
        $scale = min($size * 0.72 / imagesx($source), $size * 0.72 / imagesy($source));
        $w = max(1, (int) round(imagesx($source) * $scale));
        $h = max(1, (int) round(imagesy($source) * $scale));
        imagecopyresampled($canvas, $source, intdiv($size - $w, 2), intdiv($size - $h, 2), 0, 0, $w, $h, imagesx($source), imagesy($source));

        ob_start();
        imagepng($canvas);

        return ob_get_clean();
    }
}
