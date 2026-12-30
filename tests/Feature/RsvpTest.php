<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Rsvp;
use App\Models\WeddingTable;
use App\Services\DuplicateDetector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RsvpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-03-01 12:00:00');
    }

    private function payload(array $override = []): array
    {
        return array_replace([
            'submission_token' => (string) Str::uuid(),
            'attending' => true,
            'contact_first_name' => 'Željka',
            'contact_last_name' => 'Đurić-Šarić',
            'guests' => [
                ['first_name' => 'Željka', 'last_name' => 'Đurić-Šarić'],
                ['first_name' => 'Ćiro', 'last_name' => "O'Žanić"],
            ],
            'needs_room' => true,
            'room_guests' => 2,
            'web_adresa' => '',
        ], $override);
    }

    public function test_page_shows_invitation_details(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Ana &amp; Marko', false)
            ->assertSee('15. 5. 2027.')
            ->assertSee('Molimo potvrdite dolazak do 20. 4. 2027.')
            ->assertSee('Obred vjenčanja')
            ->assertSee('tel:+385910000001', false)
            ->assertSee('Jedva čekamo da zajedno nazdravimo ljubavi!')
            ->assertSee('noindex', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function test_code_contains_no_personal_data_and_page_waits_for_settings(): void
    {
        $defaults = (require config_path('wedding.php'))['defaults'];
        foreach (array_keys(self::INVITATION) as $key) {
            $this->assertEmpty($defaults[$key], $key);
        }
        config(['wedding.defaults' => $defaults]);

        $this->get('/')->assertOk()->assertSee('Pozivnica je u pripremi')->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->postJson('/potvrda-dolaska', $this->payload())->assertForbidden();
        $this->get('/admin/login')->assertOk();
        $this->assertSame(0, Rsvp::count());
    }

    public function test_attending_response_stores_each_person_separately(): void
    {
        $this->postJson('/potvrda-dolaska', $this->payload())->assertCreated();

        $rsvp = Rsvp::sole();
        $this->assertTrue($rsvp->attending);
        $this->assertTrue($rsvp->needs_room);
        $this->assertSame(2, $rsvp->room_guests);
        $this->assertSame(['Ćiro', 'Željka'], $rsvp->guests()->pluck('first_name')->sort()->values()->all());
    }

    public function test_boolean_flags_sent_as_strings_keep_the_guests(): void
    {
        $this->postJson('/potvrda-dolaska', $this->payload(['attending' => '1', 'needs_room' => '1']))->assertCreated();

        $this->assertSame(2, Guest::count());
        $this->assertSame(2, Rsvp::sole()->room_guests);
    }

    public function test_declined_response_ignores_guests_and_room(): void
    {
        $this->postJson('/potvrda-dolaska', $this->payload(['attending' => false]))->assertCreated();

        $rsvp = Rsvp::sole();
        $this->assertFalse($rsvp->attending);
        $this->assertFalse($rsvp->needs_room);
        $this->assertNull($rsvp->room_guests);
        $this->assertSame(0, Guest::count());
    }

    #[DataProvider('invalidPayloads')]
    public function test_invalid_input_is_rejected_in_croatian(array $override, string $field, string $message): void
    {
        $this->postJson('/potvrda-dolaska', $this->payload($override))
            ->assertUnprocessable()
            ->assertJsonPath('errors', fn (array $errors) => str_contains($errors[$field][0] ?? '', $message));

        $this->assertSame(0, Rsvp::count());
    }

    public static function invalidPayloads(): array
    {
        return [
            'bez odgovora' => [['attending' => null], 'attending', 'Odaberite dolazite li'],
            'bez imena' => [['contact_first_name' => ' '], 'contact_first_name', 'Upišite svoje ime'],
            'bez gostiju' => [['guests' => []], 'guests', 'Dodajte barem jednu osobu'],
            'gost bez prezimena' => [['guests' => [['first_name' => 'Ana', 'last_name' => '']]], 'guests.0.last_name', 'Upišite prezime'],
            'poveznica kao ime' => [['contact_first_name' => 'http://spam.example'], 'contact_first_name', 'samo slova'],
            'predugo ime' => [['contact_first_name' => str_repeat('a', 81)], 'contact_first_name', 'najviše 80'],
            'previše gostiju' => [['guests' => array_fill(0, 16, ['first_name' => 'Ana', 'last_name' => 'Horvat'])], 'guests', 'najviše 15'],
            'soba za više osoba nego gostiju' => [['room_guests' => 3], 'room_guests', 'ne može biti veći'],
            'soba bez broja osoba' => [['room_guests' => null], 'room_guests', 'za koliko osoba'],
            'bez odgovora o sobi' => [['needs_room' => null], 'needs_room', 'Odaberite trebate li sobu'],
        ];
    }

    public function test_repeated_submission_of_the_same_form_is_stored_once(): void
    {
        $payload = $this->payload();

        $this->postJson('/potvrda-dolaska', $payload)->assertCreated();
        $this->postJson('/potvrda-dolaska', $payload)->assertCreated();

        $this->assertSame(1, Rsvp::count());
        $this->assertSame(2, Guest::count());
    }

    public function test_honeypot_submission_is_silently_dropped(): void
    {
        $this->postJson('/potvrda-dolaska', $this->payload(['web_adresa' => 'https://bot.example']))->assertCreated();

        $this->assertSame(0, Rsvp::count());
    }

    public function test_form_is_open_until_the_last_minute_of_the_deadline(): void
    {
        $this->travelTo('2027-04-20 23:59:30');
        $this->postJson('/potvrda-dolaska', $this->payload())->assertCreated();
        $this->get('/')->assertSee('rsvp-title', false);

        $this->travelTo('2027-04-21 00:00:00');
        $this->postJson('/potvrda-dolaska', $this->payload())->assertForbidden()->assertJsonPath('code', 'closed');
        $this->get('/')->assertDontSee('rsvp-title', false)->assertSee('Rok za potvrdu dolaska je prošao')->assertSee('091 000 0002');

        $this->assertSame(1, Rsvp::count());
    }

    public function test_number_of_requests_is_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/potvrda-dolaska', $this->payload())->assertCreated();
        }

        $this->postJson('/potvrda-dolaska', $this->payload())->assertTooManyRequests()->assertJsonPath('message', fn ($m) => str_contains($m, 'Previše pokušaja'));
    }

    public function test_possible_duplicates_are_flagged_but_kept(): void
    {
        $this->postJson('/potvrda-dolaska', $this->payload());
        $this->postJson('/potvrda-dolaska', $this->payload([
            'contact_first_name' => 'DURIC SARIC', 'contact_last_name' => 'zeljka',
            'guests' => [['first_name' => 'Netko', 'last_name' => 'Drugi']], 'room_guests' => 1,
        ]));
        Rsvp::factory()->create(['contact_first_name' => 'Ivo', 'contact_last_name' => 'Ivić']);

        $detector = new DuplicateDetector;
        $this->assertEqualsCanonicalizing(Rsvp::take(2)->pluck('id')->all(), $detector->rsvpIds());
        $this->assertSame(3, Rsvp::count());

        $detector->dismiss(Rsvp::first());
        $this->assertSame([], $detector->rsvpIds());
    }

    public function test_changing_response_to_declined_frees_the_seat(): void
    {
        $table = WeddingTable::factory()->create();
        $rsvp = Rsvp::factory()->create();
        $guest = $rsvp->guests()->create(['first_name' => 'Ana', 'last_name' => 'Anić', 'wedding_table_id' => $table->id]);

        $rsvp->update(['attending' => false]);

        $this->assertNull($guest->refresh()->wedding_table_id);
        $this->assertSame(0, Guest::attending()->count());
    }
}
