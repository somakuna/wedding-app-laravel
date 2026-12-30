<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rsvp extends Model
{
    use HasFactory;

    protected $fillable = [
        'submission_token', 'contact_first_name', 'contact_last_name', 'attending',
        'needs_room', 'room_guests', 'admin_note', 'duplicate_dismissed', 'submitted_at',
    ];

    protected $attributes = ['needs_room' => false, 'duplicate_dismissed' => false];

    protected function casts(): array
    {
        return [
            'attending' => 'boolean',
            'needs_room' => 'boolean',
            'room_guests' => 'integer',
            'duplicate_dismissed' => 'boolean',
            'submitted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Rsvp $rsvp) {
            $rsvp->submitted_at ??= now();

            if (! $rsvp->attending) {
                $rsvp->needs_room = false;
            }

            if (! $rsvp->needs_room) {
                $rsvp->room_guests = null;
            }
        });

        // Tko ne dolazi, ne zauzima mjesto za stolom. Zapisi gostiju ostaju.
        static::saved(function (Rsvp $rsvp) {
            if (! $rsvp->attending) {
                $rsvp->guests()->whereNotNull('wedding_table_id')->update(['wedding_table_id' => null]);
            }
        });
    }

    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    public function contactName(): string
    {
        return $this->contact_first_name.' '.$this->contact_last_name;
    }
}
