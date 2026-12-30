<?php

namespace Database\Factories;

use App\Models\WeddingTable;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WeddingTable> */
class WeddingTableFactory extends Factory
{
    private static int $number = 100;

    public function definition(): array
    {
        return [
            'number' => ++self::$number,
            'name' => null,
            'shape' => 'round',
            'capacity' => 8,
            'position_x' => 0.5,
            'position_y' => 0.5,
            'rotation' => 0,
        ];
    }
}
