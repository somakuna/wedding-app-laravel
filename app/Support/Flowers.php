<?php

namespace App\Support;

/** Ilustracije cvijeća iz public/cvijece (izrađuje ih tools/flowers/build.mjs). */
class Flowers
{
    public const SHAPES = ['bouquet' => ['buket', 470, 636], 'sprig' => ['grancica', 360, 90]];

    public function __construct(private Settings $settings) {}

    /** Na tamnoj podlozi cvijeće je uvijek bijelo, da ostane vidljivo uz svaku paletu. */
    public function url(string $shape, bool $onDark = false): string
    {
        $flowers = config('wedding.flowers');
        $flower = array_key_exists($key = (string) $this->settings->get('flower'), $flowers) ? $key : array_key_first($flowers);
        $tones = $flowers[$flower]['tones'];
        $tone = $onDark ? 'bijela' : $this->settings->get('flower_tone');

        return self::file($flower, $shape, in_array($tone, $tones, true) ? $tone : $tones[0]);
    }

    public static function file(string $flower, string $shape, string $tone): string
    {
        $path = 'cvijece/'.$flower.'-'.self::SHAPES[$shape][0].'-'.$tone.'.svg';

        return '/'.$path.'?v='.substr(md5((string) @filemtime(public_path($path))), 0, 8);
    }

    /** Svi buketi za pregled u administraciji: [cvijet][ton] => adresa. */
    public static function previews(): array
    {
        return collect(config('wedding.flowers'))
            ->map(fn (array $flower, string $key) => collect($flower['tones'])->mapWithKeys(fn (string $tone) => [$tone => self::file($key, 'bouquet', $tone)])->all())
            ->all();
    }
}
