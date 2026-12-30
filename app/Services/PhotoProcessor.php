<?php

namespace App\Services;

use App\Support\Palette;
use App\Support\Settings;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Priprema naslovnu fotografiju (AVIF/WebP u više širina) i sliku za dijeljenje poveznice. */
class PhotoProcessor
{
    private const WIDTHS = [480, 720, 900, 1200, 1600];

    public function __construct(private readonly Settings $settings) {}

    /** Obrađuje i postavlja novu naslovnu fotografiju. */
    public function replace(string $sourcePath): void
    {
        ini_set('memory_limit', '768M');

        $image = $this->load($sourcePath);
        $width = imagesx($image);
        $widths = array_values(array_filter(self::WIDTHS, fn (int $w) => $w <= $width)) ?: [$width];
        $formats = $this->supportsAvif() ? ['avif', 'webp'] : ['webp'];
        $path = 'photo/'.Str::lower(Str::random(12));
        $disk = Storage::disk('public');

        foreach ($widths as $w) {
            $resized = $w === $width ? $image : imagescale($image, $w, -1, IMG_BICUBIC);

            foreach ($formats as $format) {
                $disk->put("{$path}-{$w}.{$format}", $this->encode($resized, $format));
            }
        }

        $old = $this->settings->get('photo');
        $max = max($widths);

        $this->settings->set(['photo' => [
            'path' => $path,
            'widths' => $widths,
            'formats' => $formats,
            'width' => $max,
            'height' => (int) round(imagesy($image) * $max / $width),
        ]]);

        if (is_array($old)) {
            $this->deleteFiles($old);
        }

        $this->refreshShareImage();
    }

    public function remove(): void
    {
        if (is_array($old = $this->settings->get('photo'))) {
            $this->settings->set(['photo' => null]);
            $this->deleteFiles($old);
            $this->refreshShareImage();
        }
    }

    /** Open Graph slika 1200x630: fotografija para, imena i datum. */
    public function refreshShareImage(): void
    {
        // Bez imena i datuma nema što pisati na slici; izradit će se pri prvom spremanju postavki.
        if (! $this->settings->isConfigured()) {
            return;
        }

        ini_set('memory_limit', '768M');

        $canvas = imagecreatetruecolor(1200, 630);
        $colors = app(Palette::class)->colors();
        [$cream, $bordo, $green, $text] = array_map(
            fn (string $key) => imagecolorallocate($canvas, ...Palette::rgb($colors[$key])),
            ['background', 'primary', 'accent', 'text'],
        );
        imagefill($canvas, 0, 0, $cream);

        $left = 0;
        $photo = $this->settings->get('photo');
        $file = is_array($photo) ? Storage::disk('public')->path("{$photo['path']}-".max($photo['widths']).'.webp') : null;

        if ($file && is_file($file)) {
            $left = 470;
            $source = imagecreatefromwebp($file);
            [$sw, $sh] = [imagesx($source), imagesy($source)];
            $scale = max($left / $sw, 630 / $sh);
            [$cw, $ch] = [(int) ($left / $scale), (int) (630 / $scale)];
            $x = (int) (($sw - $cw) * $this->settings->get('photo_focus_x') / 100);
            $y = (int) (($sh - $ch) * $this->settings->get('photo_focus_y') / 100);
            imagecopyresampled($canvas, $source, 0, 0, $x, $y, $left, 630, $cw, $ch);
        }

        imagesetthickness($canvas, 8);
        imagerectangle($canvas, $left + 28, 28, 1172, 602, $green);
        imagesetthickness($canvas, 1);
        imagerectangle($canvas, $left + 42, 42, 1158, 588, $green);

        $center = (int) (($left + 1200) / 2);
        $this->centerText($canvas, $this->settings->names(), 'GreatVibes-Regular.ttf', 84, $center, 325, $bordo, 1080 - $left);
        $this->centerText($canvas, Settings::formatDate($this->settings->weddingDate()), 'AlegreyaSans-Regular.ttf', 34, $center, 420, $text, 1080 - $left);

        ob_start();
        imagejpeg($canvas, null, 84);
        $path = 'photo/og-'.Str::lower(Str::random(12)).'.jpg';
        Storage::disk('public')->put($path, ob_get_clean());

        $old = $this->settings->get('og_image');
        $this->settings->set(['og_image' => $path]);

        if ($old) {
            Storage::disk('public')->delete($old);
        }
    }

    private function centerText(GdImage $canvas, string $text, string $font, float $size, int $center, int $baseline, int $color, int $maxWidth): void
    {
        $file = resource_path('fonts/'.$font);
        $box = imagettfbbox($size, 0, $file, $text);

        if ($maxWidth < $box[2] - $box[0]) {
            $size *= $maxWidth / ($box[2] - $box[0]);
            $box = imagettfbbox($size, 0, $file, $text);
        }

        imagettftext($canvas, $size, 0, (int) ($center - ($box[2] + $box[0]) / 2), $baseline, $color, $file, $text);
    }

    private function load(string $path): GdImage
    {
        $image = @imagecreatefromstring((string) @file_get_contents($path));

        if (! $image) {
            throw new RuntimeException('Datoteka nije ispravna slika.');
        }

        // Fotografije s mobitela često su zarotirane samo oznakom u EXIF-u.
        $orientation = function_exists('exif_read_data') ? (@exif_read_data($path)['Orientation'] ?? 1) : 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        $image = $angle ? imagerotate($image, $angle, 0) : $image;
        imagepalettetotruecolor($image);

        return $image;
    }

    private function encode(GdImage $image, string $format): string
    {
        ob_start();
        $format === 'avif' ? imageavif($image, null, 42, 5) : imagewebp($image, null, 78);

        return (string) ob_get_clean();
    }

    private function supportsAvif(): bool
    {
        return function_exists('imageavif') && (gd_info()['AVIF Support'] ?? false);
    }

    private function deleteFiles(array $photo): void
    {
        foreach ($photo['widths'] as $w) {
            foreach ($photo['formats'] as $format) {
                Storage::disk('public')->delete("{$photo['path']}-{$w}.{$format}");
            }
        }
    }
}
