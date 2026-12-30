<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Izmišljeni podaci; u kodu aplikacije ta su polja prazna. */
    protected const INVITATION = [
        'person_one' => 'Ana', 'person_two' => 'Marko', 'wedding_date' => '2027-05-15', 'rsvp_deadline' => '2027-04-20',
        'schedule' => [['time' => '17:00', 'title' => 'Obred vjenčanja', 'location' => 'Glavni trg 1, Zagreb', 'map_url' => null]],
        'contacts' => [['name' => 'Ana', 'phone' => '091 000 0001'], ['name' => 'Marko', 'phone' => '091 000 0002']],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['wedding.defaults' => [...config('wedding.defaults'), ...self::INVITATION]]);
    }
}
