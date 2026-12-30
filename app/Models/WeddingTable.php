<?php

namespace App\Models;

use App\Enums\TableShape;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeddingTable extends Model
{
    use HasFactory;

    protected $fillable = ['number', 'name', 'shape', 'capacity', 'position_x', 'position_y', 'rotation'];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'shape' => TableShape::class,
            'capacity' => 'integer',
            'position_x' => 'float',
            'position_y' => 'float',
            'rotation' => 'integer',
        ];
    }

    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    public function label(): string
    {
        return 'Stol '.$this->number.($this->name ? ' – '.$this->name : '');
    }
}
