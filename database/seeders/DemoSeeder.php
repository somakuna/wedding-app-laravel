<?php

namespace Database\Seeders;

use App\Models\Guest;
use App\Models\Rsvp;
use App\Models\User;
use App\Models\WeddingTable;
use App\Services\PhotoProcessor;
use App\Services\SeatingService;
use App\Support\Settings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/** Izmišljeni podaci za isprobavanje. Odbija rad u produkciji i nad postojećim podacima. */
class DemoSeeder extends Seeder
{
    public function run(SeatingService $seating, PhotoProcessor $photos, Settings $settings): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo podaci ne smiju se unositi u produkciju.');
        }

        if (Rsvp::exists() || Guest::exists() || WeddingTable::exists()) {
            throw new RuntimeException('Baza već sadrži podatke. Za čisti demo: php artisan migrate:fresh --seeder=DemoSeeder');
        }

        // migrate:fresh briše tablicu postavki, ali ne i njihovu predmemoriju.
        $settings->flush();
        $settings->set([
            'person_one' => 'Ana', 'person_two' => 'Marko',
            'wedding_date' => now()->addMonths(6)->toDateString(), 'rsvp_deadline' => now()->addMonths(5)->toDateString(),
            'schedule' => [
                ['time' => '16:00', 'title' => 'Obred vjenčanja', 'location' => 'Primjer dvorane, Glavni trg 1, Zagreb', 'map_url' => null],
                ['time' => '19:00', 'title' => 'Proslava i večera', 'location' => 'Primjer hotela, Glavna ulica 2, Zagreb', 'map_url' => null],
            ],
            'contacts' => [['name' => 'Ana', 'phone' => '091 000 0001'], ['name' => 'Marko', 'phone' => '091 000 0002']],
        ]);

        if (is_file($photo = base_path('img/header.jpg'))) {
            $photos->replace($photo);
        }

        User::firstOrCreate(['email' => 'demo@example.com'], ['name' => 'Demo administrator', 'password' => 'demo-lozinka-1']);

        $families = [
            ['Čačić', ['Ana', 'Marko']], ['Ćosić', ['Željka', 'Ivan', 'Luka']], ['Đurić', ['Šime', 'Nika']],
            ['Šarić', ['Petra', 'Tomislav', 'Mia', 'Jan']], ['Žanić', ['Dora']], ['Cindrić', ['Filip', 'Ena']],
            ['Dvoržak', ['Karlo', 'Iva']], ['Horvat', ['Josip', 'Marija', 'Tea']], ['Kovačević', ['Damir', 'Sanja']],
            ['Babić', ['Hrvoje', 'Lucija', 'Roko', 'Ema']], ['Novak', ['Vedran']], ['Zorić', ['Klara', 'Matej']],
            ['Lončar', ['Goran', 'Jasna']], ['Perković', ['Nina', 'Borna']], ['Matić', ['Zvonimir', 'Ljerka', 'Stjepan']],
        ];

        foreach ($families as $i => [$last, $names]) {
            $rsvp = Rsvp::create([
                'submission_token' => (string) Str::uuid(),
                'contact_first_name' => $names[0], 'contact_last_name' => $last,
                'attending' => true,
                'needs_room' => $i % 3 === 0,
                'room_guests' => $i % 3 === 0 ? count($names) : null,
                'submitted_at' => now()->subDays(20 - $i),
            ]);
            $rsvp->guests()->createMany(array_map(fn ($n) => ['first_name' => $n, 'last_name' => $last], $names));
        }

        // Mogući duplikat: ista osoba poslala je obrazac dvaput.
        $duplicate = Rsvp::create(['contact_first_name' => 'Dora', 'contact_last_name' => 'Zanic', 'attending' => true, 'submitted_at' => now()]);
        $duplicate->guests()->create(['first_name' => 'Dora', 'last_name' => 'Zanic']);

        foreach ([['Igor', 'Grgić'], ['Vesna', 'Jurić']] as [$first, $last]) {
            Rsvp::create(['contact_first_name' => $first, 'contact_last_name' => $last, 'attending' => false, 'submitted_at' => now()]);
        }

        Guest::create(['first_name' => 'Đurđica', 'last_name' => 'Špoljar']);

        $seating->resizeTo(8);
        $first = WeddingTable::orderBy('number')->first();
        $first->update(['name' => 'Mladenci', 'shape' => 'rectangular', 'capacity' => 6]);

        $tables = WeddingTable::orderBy('number')->take(3)->get();
        foreach (Guest::attending()->orderBy('id')->take(18)->get() as $i => $guest) {
            $seating->assign($guest, $tables[intdiv($i, 6)]->id);
        }
    }
}
