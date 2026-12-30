<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRsvpRequest extends FormRequest
{
    /** Slova (i dijakritici), razmak, crtica, apostrof i točka. */
    public const NAME_REGEX = "/^[\p{L}\p{M}][\p{L}\p{M} .'’\-]*$/u";

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $clean = fn ($v) => is_string($v) ? trim(preg_replace('/\s+/u', ' ', $v)) : $v;

        $this->merge([
            'contact_first_name' => $clean($this->input('contact_first_name')),
            'contact_last_name' => $clean($this->input('contact_last_name')),
        ]);

        // Uvjetna pravila (exclude_unless) uspoređuju stroge booleane.
        foreach (['attending', 'needs_room'] as $flag) {
            if (is_scalar($this->input($flag))) {
                $this->merge([$flag => filter_var($this->input($flag), FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $this->input($flag)]);
            }
        }

        if (is_array($this->input('guests'))) {
            $this->merge(['guests' => array_map(fn ($g) => is_array($g) ? array_map($clean, $g) : $g, array_values($this->input('guests')))]);
        }
    }

    public function rules(): array
    {
        $name = ['required', 'string', 'max:80', 'regex:'.self::NAME_REGEX];
        $guestCount = is_array($this->input('guests')) ? count($this->input('guests')) : 0;
        $max = config('wedding.max_guests_per_rsvp');

        return [
            'submission_token' => ['required', 'uuid'],
            'attending' => ['required', 'boolean'],
            'contact_first_name' => $name,
            'contact_last_name' => $name,
            'guests' => ['exclude_unless:attending,true', 'required', 'array', 'min:1', "max:{$max}"],
            'guests.*' => ['exclude_unless:attending,true', 'array:first_name,last_name'],
            'guests.*.first_name' => ['exclude_unless:attending,true', ...$name],
            'guests.*.last_name' => ['exclude_unless:attending,true', ...$name],
            'needs_room' => ['exclude_unless:attending,true', 'required', 'boolean'],
            'room_guests' => ['exclude_unless:attending,true', 'exclude_unless:needs_room,true', 'required', 'integer', 'min:1', "max:{$guestCount}"],
        ];
    }

    public function messages(): array
    {
        return [
            'attending.required' => 'Odaberite dolazite li na vjenčanje.',
            'contact_first_name.required' => 'Upišite svoje ime.',
            'contact_last_name.required' => 'Upišite svoje prezime.',
            'guests.required' => 'Dodajte barem jednu osobu.',
            'guests.min' => 'Dodajte barem jednu osobu.',
            'guests.max' => 'Odjednom možete prijaviti najviše :max osoba.',
            'guests.*.first_name.required' => 'Upišite ime osobe.',
            'guests.*.last_name.required' => 'Upišite prezime osobe.',
            'regex' => 'Ime i prezime mogu sadržavati samo slova, razmak, crticu i apostrof.',
            'needs_room.required' => 'Odaberite trebate li sobu.',
            'room_guests.required' => 'Upišite za koliko osoba trebate sobu.',
            'room_guests.integer' => 'Broj osoba mora biti cijeli broj.',
            'room_guests.min' => 'Broj osoba mora biti barem 1.',
            'room_guests.max' => 'Broj osoba za sobu ne može biti veći od broja prijavljenih gostiju (:max).',
        ];
    }
}
