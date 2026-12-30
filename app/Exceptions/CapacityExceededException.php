<?php

namespace App\Exceptions;

use App\Models\WeddingTable;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class CapacityExceededException extends RuntimeException
{
    public function __construct(public readonly WeddingTable $table, public readonly int $occupied, public readonly int $capacity)
    {
        parent::__construct("Stol {$table->number} ima {$capacity} mjesta, a bilo bi ih zauzeto {$occupied}. Želite li ipak nastaviti?");
    }

    public function render(): JsonResponse
    {
        return response()->json(['code' => 'over_capacity', 'message' => $this->getMessage()], 409);
    }

    public function report(): bool
    {
        return true;
    }
}
