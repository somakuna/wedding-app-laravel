<?php

namespace App\Services;

use App\Models\Guest;
use App\Models\Rsvp;
use App\Models\WeddingTable;

class WeddingStats
{
    /** @return array<string, int> */
    public function get(): array
    {
        $tables = WeddingTable::withCount('guests')->get();

        return [
            'responses' => Rsvp::count(),
            'attending' => Guest::attending()->count(),
            'declined' => Rsvp::where('attending', false)->count(),
            'rooms' => Rsvp::where('needs_room', true)->count(),
            'room_guests' => (int) Rsvp::where('needs_room', true)->sum('room_guests'),
            'seated' => Guest::whereNotNull('wedding_table_id')->count(),
            'unseated' => Guest::attending()->whereNull('wedding_table_id')->count(),
            // Prekoračen stol ne umanjuje slobodna mjesta za drugim stolovima.
            'free_seats' => (int) $tables->sum(fn (WeddingTable $t) => max(0, $t->capacity - $t->guests_count)),
            'tables' => $tables->count(),
        ];
    }
}
