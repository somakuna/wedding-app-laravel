<?php

namespace Tests\Feature;

use App\Filament\Pages\GuestListPage;
use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\Guests\Pages\ManageGuests;
use App\Filament\Resources\Rsvps\Pages\CreateRsvp;
use App\Filament\Resources\Rsvps\Pages\EditRsvp;
use App\Filament\Resources\Rsvps\Pages\ListRsvps;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Guest;
use App\Models\Rsvp;
use App\Models\User;
use App\Models\WeddingTable;
use App\Services\PhotoProcessor;
use App\Services\SeatingService;
use App\Services\WeddingStats;
use App\Support\Palette;
use App\Support\Settings;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function signIn(): User
    {
        $this->actingAs($user = User::factory()->create());

        return $user;
    }

    #[DataProvider('adminUrls')]
    public function test_admin_pages_require_login(string $url): void
    {
        $this->get($url)->assertRedirect('/admin/login');

        $this->signIn();
        $this->get($url)->assertOk();
    }

    public static function adminUrls(): array
    {
        return collect(['', '/odgovori', '/odgovori/novi', '/gosti', '/plan-stolova', '/plan-stolova/api', '/popis-gostiju',
            '/popis/abecedno/ispis', '/popis/stolovi/ispis', '/popis/abecedno/excel', '/popis/stolovi/excel', '/postavke', '/administratori'])
            ->mapWithKeys(fn ($u) => ["/admin{$u}" => ["/admin{$u}"]])->all();
    }

    public function test_seating_api_rejects_unauthenticated_changes(): void
    {
        $table = WeddingTable::factory()->create();
        $guest = Guest::factory()->create();

        $this->putJson("/admin/plan-stolova/api/guests/{$guest->id}", ['table_id' => $table->id])->assertUnauthorized();
        $this->deleteJson("/admin/plan-stolova/api/tables/{$table->id}")->assertUnauthorized();
        $this->assertNull($guest->refresh()->wedding_table_id);
    }

    public function test_there_is_no_public_registration(): void
    {
        $this->get('/admin/register')->assertNotFound();
        $this->get('/register')->assertNotFound();
    }

    public function test_first_admin_is_created_with_command(): void
    {
        $this->artisan('admin:create', ['--name' => 'Ana', '--email' => 'ana@example.com'])
            ->expectsQuestion('Lozinka (najmanje 10 znakova, slova i brojke)', 'sigurna-lozinka-1')
            ->expectsQuestion('Ponovite lozinku', 'sigurna-lozinka-1')->assertSuccessful();
        $this->artisan('admin:create', ['--name' => 'X', '--email' => 'x@example.com'])
            ->expectsQuestion('Lozinka (najmanje 10 znakova, slova i brojke)', 'kratka')
            ->expectsQuestion('Ponovite lozinku', 'kratka')->assertFailed();

        $this->assertSame('ana@example.com', User::sole()->email);
        $this->assertNotSame('sigurna-lozinka-1', User::sole()->password);
    }

    public function test_own_account_cannot_be_deleted(): void
    {
        $me = $this->signIn();
        $other = User::factory()->create();

        Livewire::test(ManageUsers::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($me))
            ->callAction(TestAction::make(DeleteAction::class)->table($other));

        $this->assertSame([$me->id], User::pluck('id')->all());
    }

    public function test_statistics(): void
    {
        $table = WeddingTable::factory()->create(['capacity' => 4]);
        $over = WeddingTable::factory()->create(['capacity' => 1]);
        $rsvp = Rsvp::factory()->create(['needs_room' => true, 'room_guests' => 2]);
        Guest::factory(2)->for($rsvp)->create(['wedding_table_id' => $table->id]);
        Guest::factory(2)->create(['wedding_table_id' => $over->id]);
        Guest::factory()->create();
        Guest::factory()->for(Rsvp::factory()->declined())->create();

        $this->assertSame([
            'responses' => 2, 'attending' => 5, 'declined' => 1, 'rooms' => 1, 'room_guests' => 2,
            'seated' => 4, 'unseated' => 1, 'free_seats' => 2, 'tables' => 2,
        ], app(WeddingStats::class)->get());
    }

    public function test_settings_change_table_count_and_ask_before_removing_occupied_tables(): void
    {
        $this->signIn();

        Livewire::test(ManageSettings::class)->fillForm(['table_count' => 3])->call('save')->assertHasNoFormErrors();
        $this->assertSame(3, WeddingTable::count());

        $guest = Guest::factory()->create(['wedding_table_id' => WeddingTable::first()->id]);

        Livewire::test(ManageSettings::class)->fillForm(['table_count' => 0])->call('save')
            ->assertActionMounted('confirmTableRemoval')
            ->tap(fn () => $this->assertSame(3, WeddingTable::count()))
            ->callMountedAction();

        $this->assertSame(0, WeddingTable::count());
        $this->assertNull($guest->refresh()->wedding_table_id);
    }

    public function test_settings_update_public_page_and_deadline(): void
    {
        $this->signIn();
        $this->travelTo('2027-04-22 10:00:00');

        Livewire::test(ManageSettings::class)
            ->fillForm(['rsvp_deadline' => '2027-04-25', 'photo_side' => 'right', 'closing_text' => 'Vidimo se!'])
            ->call('save')->assertHasNoFormErrors();

        $this->get('/')->assertSee('Molimo potvrdite dolazak do 25. 4. 2027.')->assertSee('split:flex-row-reverse', false)
            ->assertSee('Vidimo se!')->assertSee('rsvp-title', false);
    }

    public function test_empty_invitation_is_published_after_settings_are_filled_in(): void
    {
        config(['wedding.defaults' => (require config_path('wedding.php'))['defaults']]);
        $this->signIn();
        $this->travelTo('2027-03-01 12:00:00');
        $this->get('/admin/popis/abecedno/ispis')->assertOk();
        $this->get('/admin/postavke')->assertOk();

        $photo = UploadedFile::fake()->image('par.jpg', 900, 1600);
        app(PhotoProcessor::class)->replace($photo->getPathname());
        $this->assertNull(app(Settings::class)->get('og_image'));

        Livewire::test(ManageSettings::class)->call('save')->assertHasFormErrors(['person_one', 'wedding_date', 'schedule', 'contacts']);
        Livewire::test(ManageSettings::class)->fillForm(self::INVITATION)->call('save')->assertHasNoFormErrors();

        $this->get('/')->assertSee('Ana &amp; Marko', false)->assertSee('rsvp-title', false)->assertSee('og:image', false);
    }

    public function test_admin_command_can_generate_a_password(): void
    {
        $this->assertSame(0, Artisan::call('admin:create', ['--name' => 'Ana', '--email' => 'ana@example.com', '--generate' => true, '--no-interaction' => true]));
        preg_match('/Lozinka: (\S+)/', Artisan::output(), $match);
        $this->assertTrue(auth()->validate(['email' => 'ana@example.com', 'password' => $match[1] ?? '']));
    }

    public function test_error_pages_are_in_croatian(): void
    {
        $this->get('/nepostojeca')->assertNotFound()->assertSee('Stranica nije pronađena');

        foreach ([403, 404, 419, 429, 500, 503] as $code) {
            $this->view("errors.{$code}")->assertSee('lang="hr"', false);
        }
    }

    public function test_palette_and_flowers_change_the_public_page(): void
    {
        $this->get('/')->assertSee('--color-bordo:#6b1f2e', false)->assertSee('/cvijece/kale-buket-bordo.svg', false);
        $this->signIn();

        Livewire::test(ManageSettings::class)
            ->fillForm(['palette' => 'plava', 'flower' => 'ruze', 'flower_tone' => 'ruzicasta'])
            ->call('save')->assertHasNoFormErrors();
        $this->get('/')->assertSee('--color-bordo:#27405f', false)->assertSee('content="#27405f"', false)
            ->assertSee('/cvijece/ruze-buket-ruzicasta.svg', false)->assertSee('/cvijece/ruze-buket-bijela.svg', false);

        // Jasmin postoji samo u bijeloj boji.
        app(Settings::class)->set(['flower' => 'jasmin', 'flower_tone' => 'bordo']);
        $this->get('/')->assertSee('/cvijece/jasmin-buket-bijela.svg', false)->assertDontSee('jasmin-buket-bordo', false);
    }

    public function test_custom_colours_must_be_valid_and_readable(): void
    {
        $this->signIn();
        $form = fn (array $colors) => Livewire::test(ManageSettings::class)->fillForm([
            'palette' => 'custom',
            'palette_custom' => [...['primary' => '#334455', 'dark' => '#112233', 'background' => '#ffffff', 'accent' => '#8899aa', 'text' => '#222222'], ...$colors],
        ])->call('save');

        $form(['primary' => '#ffeeee'])->assertHasFormErrors(['palette_custom.primary']);
        $form(['accent' => 'red;}body{display:none'])->assertHasFormErrors(['palette_custom.accent']);
        $this->assertSame('bordo', app(Settings::class)->get('palette'));

        $form([])->assertHasNoFormErrors();
        $this->get('/')->assertSee('--color-bordo:#334455', false);
    }

    public function test_every_palette_is_readable_and_every_flower_file_exists(): void
    {
        foreach (config('wedding.palettes') as $key => $palette) {
            $colors = Palette::derive($palette['colors']);
            foreach (['primary', 'dark', 'text', 'accent_dark'] as $name) {
                $this->assertGreaterThanOrEqual(Palette::MIN_CONTRAST, Palette::contrast($colors[$name], $colors['background']), "{$key}: {$name}");
            }
        }

        foreach (config('wedding.flowers') as $key => $flower) {
            foreach ([...$flower['tones'], 'bijela'] as $tone) {
                $this->assertFileExists(public_path("cvijece/{$key}-buket-{$tone}.svg"));
                $this->assertFileExists(public_path("cvijece/{$key}-grancica-{$tone}.svg"));
            }
        }
    }

    public function test_uploaded_photo_is_optimised_and_replaces_the_old_one(): void
    {
        $this->signIn();

        foreach ([1, 2] as $_) {
            Livewire::test(ManageSettings::class)
                ->fillForm(['photo_upload' => UploadedFile::fake()->image('par.jpg', 900, 1600)])
                ->call('save')->assertHasNoFormErrors();
        }

        $photo = app(Settings::class)->get('photo');
        $this->assertSame([480, 720, 900], $photo['widths']);
        // Jedna fotografija u svim veličinama i formatima + jedna slika za dijeljenje.
        $this->assertCount(count($photo['widths']) * count($photo['formats']) + 1, Storage::disk('public')->files('photo'));
        $this->assertSame([], Storage::disk('local')->files('uploads'));
        $this->get('/')->assertSee('<picture>', false)->assertSee('og:image', false);
    }

    public function test_response_with_guests_can_be_added_and_edited(): void
    {
        $this->signIn();

        Livewire::test(CreateRsvp::class)->fillForm([
            'contact_first_name' => 'Ana', 'contact_last_name' => 'Anić', 'attending' => true,
            'guests' => [['first_name' => 'Ana', 'last_name' => 'Anić'], ['first_name' => 'Ivo', 'last_name' => 'Anić']],
            'needs_room' => true, 'room_guests' => 3,
        ])->call('create')->assertHasFormErrors(['room_guests'])->fillForm(['room_guests' => 2])->call('create')->assertHasNoFormErrors();

        $rsvp = Rsvp::sole();
        $this->assertSame(2, $rsvp->guests()->count());

        Livewire::test(EditRsvp::class, ['record' => $rsvp->id])
            ->fillForm(['admin_note' => 'Vegetarijanska hrana'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Vegetarijanska hrana', $rsvp->refresh()->admin_note);

        Livewire::test(EditRsvp::class, ['record' => $rsvp->id])->fillForm(['attending' => 0])->call('save')->assertHasNoFormErrors();
        Livewire::test(EditRsvp::class, ['record' => $rsvp->id])->fillForm(['admin_note' => 'Otkazali'])->call('save')->assertHasNoFormErrors();
        $this->assertFalse($rsvp->refresh()->attending);
        $this->assertSame(2, $rsvp->guests()->count());
    }

    public function test_guest_search_ignores_diacritics_and_word_order(): void
    {
        $this->signIn();
        $match = Guest::factory()->create(['first_name' => 'Đurđica', 'last_name' => 'Čačić']);
        $other = Guest::factory()->create(['first_name' => 'Ivan', 'last_name' => 'Horvat']);

        Livewire::test(ManageGuests::class)->searchTable('cacic durd')->assertCanSeeTableRecords([$match])->assertCanNotSeeTableRecords([$other]);

        $rsvp = Rsvp::factory()->create();
        $rsvp->guests()->create(['first_name' => 'Šime', 'last_name' => 'Žužul']);
        Livewire::test(ListRsvps::class)->searchTable('zuzul')->assertCanSeeTableRecords([$rsvp])->searchTable('nepostojeci')->assertCanNotSeeTableRecords([$rsvp]);
    }

    public function test_manual_guest_on_full_table_requires_confirmation(): void
    {
        $this->signIn();
        $table = WeddingTable::factory()->create(['capacity' => 1]);
        Guest::factory()->create(['wedding_table_id' => $table->id]);
        $data = ['first_name' => 'Ana', 'last_name' => 'Anić', 'wedding_table_id' => $table->id];

        Livewire::test(ManageGuests::class)->callAction('create', $data)->assertHasFormErrors(['wedding_table_id']);
        $this->assertSame(1, Guest::count());

        Livewire::test(ManageGuests::class)->callAction('create', $data + ['allow_over_capacity' => true])->assertHasNoFormErrors();
        $this->assertSame(2, $table->guests()->count());
    }

    public function test_guest_lists_follow_croatian_alphabet(): void
    {
        $this->signIn();
        $table = WeddingTable::factory()->create(['number' => 5]);
        foreach (['Žanić', 'Zorić', 'Šarić', 'Sertić', 'Đurić', 'Dvoržak', 'Ćosić', 'Čačić', 'Cvitan'] as $last) {
            Guest::factory()->create(['first_name' => 'Ana', 'last_name' => $last, 'wedding_table_id' => $table->id]);
        }
        $expected = ['Cvitan', 'Čačić', 'Ćosić', 'Dvoržak', 'Đurić', 'Sertić', 'Šarić', 'Zorić', 'Žanić'];

        $this->get('/admin/popis/abecedno/ispis')->assertSeeInOrder($expected)->assertSee('Stol 5');
        $this->get('/admin/popis/stolovi/ispis')->assertSeeInOrder(['Stol 5', '9/8', ...$expected]);
        Livewire::test(GuestListPage::class)->assertSeeInOrder($expected);
        Livewire::withQueryParams(['pogled' => 'stolovi'])->test(GuestListPage::class)->assertSeeInOrder(['Stol 5', ...$expected]);
    }

    public function test_excel_export_keeps_names_as_text(): void
    {
        $this->signIn();
        $table = WeddingTable::factory()->create(['number' => 3, 'name' => 'Obitelj']);
        Guest::factory()->create(['first_name' => 'Ana', 'last_name' => '=1+1', 'wedding_table_id' => $table->id]);
        Guest::factory()->create(['first_name' => 'Ćiro', 'last_name' => 'Žužul']);

        $this->assertSame([
            ['Prezime', 'Ime', 'Naziv stola', 'Broj stola'], ['=1+1', 'Ana', 'Obitelj', 3], ['Žužul', 'Ćiro', 'Neraspoređen'],
        ], $this->readExcel('/admin/popis/abecedno/excel'));

        $rows = $this->readExcel('/admin/popis/stolovi/excel');
        $this->assertSame(['Stol 3 – Obitelj', '1/8'], $rows[0]);
        $this->assertContains(['Neraspoređeni', '1'], $rows);
    }

    private function readExcel(string $url): array
    {
        $response = $this->get($url)->assertOk()->assertDownload();
        $reader = new Reader;
        $reader->open($response->getFile()->getPathname());
        $rows = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $values = $row->toArray();
                while ($values && in_array(end($values), ['', null], true)) {
                    array_pop($values);
                }
                $rows[] = $values;
            }
        }
        $reader->close();

        return array_values(array_filter($rows));
    }

    public function test_stale_settings_form_does_not_remove_tables_added_elsewhere(): void
    {
        $this->signIn();
        app(SeatingService::class)->resizeTo(3);
        $page = Livewire::test(ManageSettings::class);
        app(SeatingService::class)->createTable();

        $page->fillForm(['closing_text' => 'Novi tekst'])->call('save')->assertHasNoFormErrors();

        $this->assertSame('Novi tekst', app(Settings::class)->get('closing_text'));
        $this->assertSame(4, WeddingTable::count());
    }

    public function test_hidden_custom_colours_do_not_block_saving(): void
    {
        $this->signIn();
        Livewire::test(ManageSettings::class)
            ->fillForm(['palette' => 'plava', 'palette_custom' => ['primary' => null, 'dark' => 'x', 'background' => '#ffffff', 'accent' => '#8899aa', 'text' => '#222222']])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('plava', app(Settings::class)->get('palette'));
        $this->assertSame('#6b1f2e', app(Settings::class)->get('palette_custom')['primary']);
    }

    public function test_deleting_a_guest_keeps_room_count_within_guest_count(): void
    {
        $this->signIn();
        $rsvp = Rsvp::factory()->create(['attending' => true, 'needs_room' => true, 'room_guests' => 2]);
        [$first, $second] = $rsvp->guests()->createMany([['first_name' => 'Ana', 'last_name' => 'Anić'], ['first_name' => 'Ivo', 'last_name' => 'Anić']]);

        Livewire::test(ManageGuests::class)->callAction(TestAction::make('delete')->table($first));
        $this->assertSame(1, $rsvp->refresh()->room_guests);

        Livewire::test(ManageGuests::class)->callAction(TestAction::make('delete')->table($second));
        $this->assertFalse($rsvp->refresh()->needs_room);
        $this->assertNull($rsvp->room_guests);
    }
}
