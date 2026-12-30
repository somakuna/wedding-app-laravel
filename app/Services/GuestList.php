<?php

namespace App\Services;

use App\Models\Guest;
use App\Models\WeddingTable;
use Illuminate\Support\Collection;

/** Popisi gostiju za pregled, ispis i Excel. */
class GuestList
{
    /** @return Collection<int, Guest> */
    public function alphabetical(): Collection
    {
        return Guest::attending()->with('weddingTable')->alphabetical()->get();
    }

    /** @return Collection<int, array{title: string, capacity: ?int, guests: Collection<int, Guest>}> */
    public function byTable(): Collection
    {
        $groups = WeddingTable::with(['guests' => fn ($q) => $q->alphabetical()])->orderBy('number')->get()
            ->map(fn (WeddingTable $t) => ['title' => $t->label(), 'capacity' => $t->capacity, 'guests' => $t->guests]);

        $unseated = Guest::attending()->whereNull('wedding_table_id')->alphabetical()->get();

        return $unseated->isEmpty() ? $groups->toBase() : $groups->toBase()->push(['title' => 'Neraspoređeni', 'capacity' => null, 'guests' => $unseated]);
    }
}
