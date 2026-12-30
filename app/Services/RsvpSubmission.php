<?php

namespace App\Services;

use App\Models\Rsvp;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class RsvpSubmission
{
    /** Sprema odgovor. Ponovljeno slanje istog obrasca vraća već spremljeni zapis. */
    public function store(array $data): Rsvp
    {
        if ($existing = Rsvp::firstWhere('submission_token', $data['submission_token'])) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($data) {
                $rsvp = Rsvp::create([
                    'submission_token' => $data['submission_token'],
                    'contact_first_name' => $data['contact_first_name'],
                    'contact_last_name' => $data['contact_last_name'],
                    'attending' => $data['attending'],
                    'needs_room' => $data['needs_room'] ?? false,
                    'room_guests' => $data['room_guests'] ?? null,
                    'submitted_at' => now(),
                ]);

                $rsvp->guests()->createMany($data['guests'] ?? []);

                return $rsvp;
            });
        } catch (UniqueConstraintViolationException) {
            return Rsvp::where('submission_token', $data['submission_token'])->firstOrFail();
        }
    }
}
