<?php

namespace App\Services;

use App\Models\Guest;
use App\Models\Rsvp;
use Illuminate\Support\Str;

/**
 * Traži iste osobe u različitim odgovorima. Usporedba zanemaruje velika slova,
 * dijakritike i redoslijed imena i prezimena. Ništa se ne briše automatski.
 */
class DuplicateDetector
{
    /** @var array<string, array<string, true>>|null ključ osobe => izvori ("r5" odgovor, "g9" ručno dodan gost) */
    private ?array $sources = null;

    /** @return list<int> */
    public function rsvpIds(): array
    {
        $dismissed = Rsvp::where('duplicate_dismissed', true)->pluck('id')->flip();
        $ids = [];

        foreach ($this->sources() as $sources) {
            if (count($sources) > 1) {
                foreach (array_keys($sources) as $source) {
                    if ($source[0] === 'r' && ! $dismissed->has((int) substr($source, 1))) {
                        $ids[(int) substr($source, 1)] = true;
                    }
                }
            }
        }

        return array_keys($ids);
    }

    /** Odgovori koji dijele barem jednu osobu sa zadanim odgovorom. @return list<int> */
    public function matchesFor(Rsvp $rsvp): array
    {
        $ids = [];

        foreach ($this->sources() as $sources) {
            if (isset($sources['r'.$rsvp->id])) {
                foreach (array_keys($sources) as $source) {
                    if ($source[0] === 'r' && $source !== 'r'.$rsvp->id) {
                        $ids[(int) substr($source, 1)] = true;
                    }
                }
            }
        }

        return array_keys($ids);
    }

    /** Označava odgovor i sve s kojima se podudara kao provjerene. */
    public function dismiss(Rsvp $rsvp): void
    {
        Rsvp::whereKey([$rsvp->id, ...$this->matchesFor($rsvp)])->update(['duplicate_dismissed' => true]);
        $this->sources = null;
    }

    public static function key(string $first, string $last): string
    {
        $words = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($first.' '.$last)), -1, PREG_SPLIT_NO_EMPTY);
        sort($words);

        return implode(' ', $words);
    }

    private function sources(): array
    {
        if ($this->sources !== null) {
            return $this->sources;
        }

        $sources = [];

        foreach (Rsvp::get(['id', 'contact_first_name', 'contact_last_name']) as $rsvp) {
            $sources[self::key($rsvp->contact_first_name, $rsvp->contact_last_name)]['r'.$rsvp->id] = true;
        }

        foreach (Guest::attending()->get(['id', 'rsvp_id', 'first_name', 'last_name']) as $guest) {
            $source = $guest->rsvp_id ? 'r'.$guest->rsvp_id : 'g'.$guest->id;
            $sources[self::key($guest->first_name, $guest->last_name)][$source] = true;
        }

        return $this->sources = $sources;
    }
}
