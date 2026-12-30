<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Postavke pozivnice: zadane vrijednosti iz config/wedding.php + izmjene iz baze. */
class Settings
{
    private const CACHE_KEY = 'wedding.settings';

    private ?array $values = null;

    public function all(): array
    {
        return $this->values ??= array_replace(
            config('wedding.defaults'),
            Cache::rememberForever(self::CACHE_KEY, fn () => Setting::all()->pluck('value', 'key')->all()),
        );
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key] ?? null;
    }

    public function set(array $values): void
    {
        $values = array_intersect_key($values, config('wedding.defaults'));

        DB::transaction(function () use ($values) {
            foreach ($values as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->values = null;
    }

    public function names(): string
    {
        return $this->get('person_one').' & '.$this->get('person_two');
    }

    public function weddingDate(): Carbon
    {
        return Carbon::parse($this->get('wedding_date'), config('app.timezone'));
    }

    /** Zadnji trenutak u kojem se obrazac može poslati (rok u 23:59). */
    public function deadline(): Carbon
    {
        return Carbon::parse($this->get('rsvp_deadline'), config('app.timezone'))->endOfDay();
    }

    public function rsvpOpen(): bool
    {
        return now()->lte($this->deadline());
    }

    public function rsvpText(): string
    {
        return str_replace('{rok}', self::formatDate($this->deadline()), (string) $this->get('rsvp_text'));
    }

    public static function formatDate(Carbon $date): string
    {
        return $date->format('j. n. Y.');
    }

    public static function mapUrl(array $event): string
    {
        return ($event['map_url'] ?? null)
            ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($event['location'] ?? '');
    }

    public static function telUrl(string $phone): string
    {
        $digits = preg_replace('/[^\d+]/', '', $phone);

        // Domaći broj (0xx) pretvori u međunarodni da poziv radi i iz inozemstva.
        return 'tel:'.preg_replace('/^0(?=[1-9])/', '+385', $digits);
    }

    /** Podaci za <picture> element ili null ako fotografija nije učitana. */
    public function photo(): ?array
    {
        $photo = $this->get('photo');

        if (! is_array($photo) || empty($photo['widths'])) {
            return null;
        }

        $disk = Storage::disk('public');
        $srcset = fn (string $format) => collect($photo['widths'])
            ->map(fn (int $w) => $disk->url("{$photo['path']}-{$w}.{$format}")." {$w}w")
            ->implode(', ');

        return [
            'sources' => collect($photo['formats'])->mapWithKeys(fn (string $f) => [$f => $srcset($f)])->all(),
            'src' => $disk->url("{$photo['path']}-".max($photo['widths']).'.webp'),
            'width' => $photo['width'],
            'height' => $photo['height'],
            'focus' => ((int) $this->get('photo_focus_x')).'% '.((int) $this->get('photo_focus_y')).'%',
        ];
    }

    public function ogImageUrl(): ?string
    {
        return $this->get('og_image') ? url(Storage::disk('public')->url($this->get('og_image'))) : null;
    }
}
