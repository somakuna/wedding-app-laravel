<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Guest extends Model
{
    use HasFactory;

    protected $fillable = ['rsvp_id', 'first_name', 'last_name', 'wedding_table_id'];

    protected static function booted(): void
    {
        // Broj osoba za sobu ne smije ostati veći od broja preostalih gostiju u odgovoru.
        static::deleted(function (Guest $guest) {
            $rsvp = $guest->rsvp_id ? Rsvp::withCount('guests')->find($guest->rsvp_id) : null;

            if ($rsvp?->needs_room && $rsvp->room_guests > $rsvp->guests_count) {
                $rsvp->update(['needs_room' => $rsvp->guests_count > 0, 'room_guests' => $rsvp->guests_count]);
            }
        });
    }

    public function rsvp(): BelongsTo
    {
        return $this->belongsTo(Rsvp::class);
    }

    public function weddingTable(): BelongsTo
    {
        return $this->belongsTo(WeddingTable::class);
    }

    /** Gosti koji dolaze: ručno dodani ili iz potvrdnog odgovora. */
    public function scopeAttending(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->whereNull('guests.rsvp_id')
            ->orWhereHas('rsvp', fn (Builder $r) => $r->where('attending', true)));
    }

    /** Abecedni redoslijed prema hrvatskoj kolaciji baze. */
    public function scopeAlphabetical(Builder $query): void
    {
        $query->orderBy('guests.last_name')->orderBy('guests.first_name')->orderBy('guests.id');
    }

    public function isAttending(): bool
    {
        return $this->rsvp_id === null || (bool) $this->rsvp?->attending;
    }

    public function fullName(): string
    {
        return $this->first_name.' '.$this->last_name;
    }
}
