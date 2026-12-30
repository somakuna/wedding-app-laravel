<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Produkcija ne treba početne podatke: postavke imaju zadane vrijednosti u config/wedding.php. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('Nema produkcijskih podataka za unos. Za demo: php artisan db:seed --class=DemoSeeder');
    }
}
