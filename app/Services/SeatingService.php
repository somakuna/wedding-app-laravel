<?php

namespace App\Services;

use App\Exceptions\CapacityExceededException;
use App\Exceptions\OccupiedTablesException;
use App\Models\Guest;
use App\Models\WeddingTable;
use App\Support\Settings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SeatingService
{
    public function __construct(private readonly Settings $settings) {}

    /** Smješta gosta za stol (ili ga vraća među neraspoređene kad je $tableId null). */
    public function assign(Guest $guest, ?int $tableId, bool $allowOverCapacity = false): Guest
    {
        return DB::transaction(function () use ($guest, $tableId, $allowOverCapacity) {
            if ($tableId !== null) {
                // Zaključavanje stola sprječava da dva administratora istodobno popune zadnje mjesto.
                $table = WeddingTable::lockForUpdate()->findOrFail($tableId);

                if (! $guest->loadMissing('rsvp')->isAttending()) {
                    throw ValidationException::withMessages(['wedding_table_id' => 'Gost je odbio dolazak i ne može se rasporediti.']);
                }

                $occupied = $table->guests()->whereKeyNot($guest->getKey())->count() + 1;

                if ($guest->wedding_table_id !== $table->id && $occupied > $table->capacity && ! $allowOverCapacity) {
                    throw new CapacityExceededException($table, $occupied, $table->capacity);
                }
            }

            $guest->update(['wedding_table_id' => $tableId]);

            return $guest;
        });
    }

    public function updateTable(WeddingTable $table, array $data, bool $allowOverCapacity = false): WeddingTable
    {
        return DB::transaction(function () use ($table, $data, $allowOverCapacity) {
            $table = WeddingTable::lockForUpdate()->findOrFail($table->id);

            if (isset($data['capacity']) && $data['capacity'] < $table->capacity && ! $allowOverCapacity) {
                $occupied = $table->guests()->count();

                if ($occupied > $data['capacity']) {
                    throw new CapacityExceededException($table, $occupied, (int) $data['capacity']);
                }
            }

            $table->update($data);

            return $table;
        });
    }

    /** Stvara stol; podaci koji nedostaju popunjavaju se zadanim vrijednostima. */
    public function createTable(array $data = []): WeddingTable
    {
        $existing = WeddingTable::all();
        [$x, $y] = $this->freePosition($existing);

        return WeddingTable::create($data + [
            'number' => $this->freeNumbers($existing->pluck('number'), 1)[0],
            'shape' => 'round',
            'capacity' => (int) $this->settings->get('default_table_capacity'),
            'position_x' => $x,
            'position_y' => $y,
            'rotation' => 0,
        ]);
    }

    /** Stolovi s gostima koji bi nestali smanjenjem na $target. */
    public function occupiedTablesLostAt(int $target): Collection
    {
        return $this->tablesToRemove($target)->filter(fn (WeddingTable $t) => $t->guests_count > 0)->values();
    }

    /**
     * Usklađuje broj stolova. Prvo uklanja prazne stolove (od najvećeg broja),
     * a stolove s gostima samo uz potvrdu; njihovi gosti postaju neraspoređeni.
     */
    public function resizeTo(int $target, bool $removeOccupied = false): void
    {
        DB::transaction(function () use ($target, $removeOccupied) {
            $count = WeddingTable::lockForUpdate()->get()->count();

            for (; $count < $target; $count++) {
                $this->createTable();
            }

            if ($count > $target) {
                $occupied = $this->occupiedTablesLostAt($target);

                if ($occupied->isNotEmpty() && ! $removeOccupied) {
                    throw new OccupiedTablesException($occupied);
                }

                WeddingTable::whereKey($this->tablesToRemove($target)->modelKeys())->delete();
            }
        });
    }

    private function tablesToRemove(int $target): \Illuminate\Database\Eloquent\Collection
    {
        $tables = WeddingTable::withCount('guests')->orderByDesc('number')->get();

        return $tables
            ->sortBy(fn (WeddingTable $t) => $t->guests_count > 0 ? 1 : 0) // stabilno: prazni prvi
            ->take(max(0, $tables->count() - $target))
            ->sortBy('number');
    }

    /** @return list<int> najmanji slobodni brojevi stolova */
    private function freeNumbers(Collection $used, int $howMany): array
    {
        return array_slice(array_values(array_diff(range(1, $used->count() + $howMany), $used->all())), 0, $howMany);
    }

    /** Prvo slobodno mjesto u mreži; kad je dvorana puna, mjesto najudaljenije od ostalih stolova. */
    private function freePosition(Collection $tables): array
    {
        ['width' => $w, 'height' => $h] = config('wedding.hall');
        $best = [0.5, 0.5];
        $bestDistance = -1.0;

        foreach ([[8, 5, 170], [10, 6, 155]] as [$cols, $rows, $clearance]) {
            for ($row = 0; $row < $rows; $row++) {
                for ($col = 0; $col < $cols; $col++) {
                    $spot = [round(($col + 0.5) / $cols, 5), round(($row + 0.5) / $rows, 5)];
                    $distance = $tables->isEmpty() ? INF : $tables->min(fn (WeddingTable $t) => hypot(
                        ($t->position_x - $spot[0]) * $w,
                        ($t->position_y - $spot[1]) * $h,
                    ));

                    if ($distance >= $clearance) {
                        return $spot;
                    }

                    if ($distance > $bestDistance) {
                        [$best, $bestDistance] = [$spot, $distance];
                    }
                }
            }
        }

        return $best;
    }
}
