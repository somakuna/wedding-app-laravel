<?php

namespace App\Exceptions;

use App\Models\WeddingTable;
use Illuminate\Support\Collection;
use RuntimeException;

class OccupiedTablesException extends RuntimeException
{
    /** @param Collection<int, WeddingTable> $tables */
    public function __construct(public readonly Collection $tables)
    {
        parent::__construct('Smanjenjem broja uklonili bi se stolovi s gostima: '
            .$tables->map(fn ($t) => "{$t->number} ({$t->guests_count})")->implode(', ').'.');
    }

    public function report(): bool
    {
        return true;
    }
}
