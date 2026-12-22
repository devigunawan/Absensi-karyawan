<?php

namespace App\Support;

/** Turunan warna utama perusahaan yang tetap terbaca, apa pun warna yang dipilih admin. */
class BrandColor
{
    private const MIN_CONTRAST = 4.5;

    /** @var array{int, int, int} */
    private array $rgb;

    public function __construct(string $hex)
    {
        $hex = preg_match('/^#[0-9a-f]{6}$/i', $hex) ? $hex : '#000000';
        $this->rgb = array_map('hexdec', str_split(substr($hex, 1), 2));
    }

    /** Warna asli, untuk latar tombol utama. */
    public function base(): string
    {
        return self::hex($this->rgb);
    }

    /** Warna tulisan di atas warna utama: putih atau hitam, mana yang lebih jelas. */
    public function on(): string
    {
        return self::contrast($this->rgb, [255, 255, 255]) >= self::contrast($this->rgb, [0, 0, 0]) ? '#ffffff' : '#000000';
    }

    /** Warna utama untuk tulisan di latar putih; digelapkan bila terlalu muda. */
    public function ink(): string
    {
        $rgb = $this->rgb;
        while (self::contrast($rgb, [255, 255, 255]) < self::MIN_CONTRAST) {
            $rgb = array_map(fn (int $c) => (int) floor($c * 0.95), $rgb);
        }

        return self::hex($rgb);
    }

    /** Warna sangat muda untuk latar label. */
    public function soft(): string
    {
        return self::hex($this->mix([255, 255, 255], 0.9));
    }

    /**
     * Palet 50–950 untuk panel admin. Tombol memakai 600, jadi warna itu yang disamakan.
     *
     * @return array<int, string>
     */
    public function palette(): array
    {
        $ink = new self($this->ink());
        $white = [255, 255, 255];
        $black = [0, 0, 0];

        return [
            50 => self::hex($ink->mix($white, 0.95)),
            100 => self::hex($ink->mix($white, 0.9)),
            200 => self::hex($ink->mix($white, 0.78)),
            300 => self::hex($ink->mix($white, 0.6)),
            400 => self::hex($ink->mix($white, 0.35)),
            500 => self::hex($ink->mix($white, 0.15)),
            600 => $ink->base(),
            700 => self::hex($ink->mix($black, 0.15)),
            800 => self::hex($ink->mix($black, 0.3)),
            900 => self::hex($ink->mix($black, 0.45)),
            950 => self::hex($ink->mix($black, 0.6)),
        ];
    }

    /**
     * @param  array{int, int, int}  $with
     * @return array{int, int, int}
     */
    private function mix(array $with, float $amount): array
    {
        return array_map(fn (int $a, int $b) => (int) round($a + ($b - $a) * $amount), $this->rgb, $with);
    }

    private static function hex(array $rgb): string
    {
        return vsprintf('#%02x%02x%02x', $rgb);
    }

    /** Rasio kontras WCAG 2. */
    private static function contrast(array $a, array $b): float
    {
        [$x, $y] = [self::luminance($a), self::luminance($b)];

        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    private static function luminance(array $rgb): float
    {
        [$r, $g, $b] = array_map(function (int $c) {
            $c /= 255;

            return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
