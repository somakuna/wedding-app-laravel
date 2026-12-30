<?php

namespace App\Support;

/** Boje pozivnice: gotove palete iz config/wedding.php ili vlastite, uz izvedene nijanse. */
class Palette
{
    private const HEX = '/^#[0-9a-f]{6}$/i';

    /** Najmanji kontrast teksta i podloge (WCAG AA). */
    public const MIN_CONTRAST = 4.5;

    public function __construct(private Settings $settings) {}

    /** @return array<string, string> primary, dark, background, background_dark, accent, accent_dark, text */
    public function colors(): array
    {
        $presets = config('wedding.palettes');
        $key = $this->settings->get('palette');
        $custom = $this->settings->get('palette_custom');

        return $key === 'custom' && self::isComplete($custom)
            ? self::derive($custom)
            : self::derive(($presets[$key] ?? reset($presets))['colors']);
    }

    /** CSS varijable koje nadjačavaju zadanu temu. Vrijednosti su provjereni heksadecimalni zapisi. */
    public function css(): string
    {
        $names = ['primary' => 'bordo', 'dark' => 'bordo-dark', 'background' => 'krem', 'background_dark' => 'krem-dark', 'accent' => 'zelena', 'accent_dark' => 'zelena-dark', 'text' => 'tekst'];

        return ':root{'.collect($this->colors())->map(fn (string $hex, string $key) => "--color-{$names[$key]}:{$hex}")->implode(';').'}';
    }

    public static function derive(array $colors): array
    {
        $accentDark = $colors['accent_dark'] ?? $colors['accent'];

        // Rub za fokus mora biti vidljiv i kad je odabrana svijetla boja detalja.
        for ($i = 0; $i < 20 && self::contrast($accentDark, $colors['background']) < self::MIN_CONTRAST; $i++) {
            $accentDark = self::mix($accentDark, '#000000', 0.1);
        }

        return [
            'primary' => $colors['primary'],
            'dark' => $colors['dark'],
            'background' => $colors['background'],
            'background_dark' => $colors['background_dark'] ?? self::mix($colors['background'], $colors['text'], 0.08),
            'accent' => $colors['accent'],
            'accent_dark' => $accentDark,
            'text' => $colors['text'],
        ];
    }

    public static function contrast(string $a, string $b): float
    {
        [$x, $y] = [self::luminance($a), self::luminance($b)];

        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    public static function isHex(mixed $value): bool
    {
        return is_string($value) && preg_match(self::HEX, $value) === 1;
    }

    /** @return array{int, int, int} */
    public static function rgb(string $hex): array
    {
        return array_map('hexdec', str_split(ltrim($hex, '#'), 2));
    }

    private static function isComplete(mixed $colors): bool
    {
        return is_array($colors)
            && collect(['primary', 'dark', 'background', 'accent', 'text'])->every(fn (string $key) => self::isHex($colors[$key] ?? null));
    }

    private static function mix(string $a, string $b, float $amount): string
    {
        return '#'.collect(self::rgb($a))->zip(self::rgb($b))
            ->map(fn ($pair) => sprintf('%02x', (int) round($pair[0] + ($pair[1] - $pair[0]) * $amount)))->implode('');
    }

    private static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(function (int $channel) {
            $c = $channel / 255;

            return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
