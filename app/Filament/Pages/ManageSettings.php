<?php

namespace App\Filament\Pages;

use App\Models\WeddingTable;
use App\Services\PhotoProcessor;
use App\Services\SeatingService;
use App\Support\Flowers;
use App\Support\Palette;
use App\Support\Settings;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Slider;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Throwable;

/** @property-read Schema $form */
class ManageSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Postavke';

    protected static ?string $title = 'Postavke';

    protected static ?string $slug = 'postavke';

    /** Ključevi koji se spremaju izravno iz obrasca. */
    private const KEYS = [
        'default_table_capacity', 'person_one', 'person_two', 'wedding_date', 'photo_side', 'photo_focus_x', 'photo_focus_y',
        'hero_button', 'closing_text', 'schedule', 'contacts', 'rsvp_deadline', 'rsvp_text', 'room_question', 'success_text',
        'decline_text', 'closed_text', 'privacy_text', 'palette', 'palette_custom', 'flower', 'flower_tone',
    ];

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** Broj stolova pri otvaranju stranice: stolovi se diraju samo ako ga korisnik promijeni. */
    #[Locked]
    public int $loadedTableCount = 0;

    public function mount(): void
    {
        $this->fillForm();
    }

    private function fillForm(): void
    {
        $this->loadedTableCount = WeddingTable::count();
        $this->form->fill([
            ...Arr::only(app(Settings::class)->all(), self::KEYS),
            'table_count' => $this->loadedTableCount,
            'photo_upload' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Tabs::make('Postavke')->persistTabInQueryString('kartica')->tabs([
                Tab::make('Stolovi')->columns(2)->components([
                    TextInput::make('table_count')->label('Broj stolova')->integer()->required()->minValue(0)->maxValue(config('wedding.max_tables'))
                        ->helperText('Povećanje dodaje nove numerirane stolove. Smanjenje prvo uklanja prazne stolove.'),
                    TextInput::make('default_table_capacity')->label('Zadani kapacitet stola')->integer()->required()->minValue(1)->maxValue(config('wedding.max_table_capacity'))
                        ->helperText('Vrijedi za nove stolove. Kapacitet postojećeg stola mijenja se na planu stolova.'),
                ]),
                Tab::make('Naslovnica')->columns(2)->components([
                    TextInput::make('person_one')->label('Prvo ime')->required()->maxLength(40),
                    TextInput::make('person_two')->label('Drugo ime')->required()->maxLength(40),
                    DatePicker::make('wedding_date')->label('Datum vjenčanja')->native(false)->displayFormat('j. n. Y.')->required(),
                    TextInput::make('hero_button')->label('Tekst gumba')->required()->maxLength(40),
                    Section::make('Fotografija')->columns(2)->columnSpanFull()->components([
                        View::make('filament.photo-preview')->viewData(['photo' => app(Settings::class)->photo()]),
                        Group::make([
                            FileUpload::make('photo_upload')->label('Nova fotografija')->image()->disk('local')->directory('uploads')->visibility('private')
                                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(20480)
                                ->helperText('Najbolje uspravna, omjera 9:16. JPG, PNG ili WebP do 20 MB. Zamjenjuje postojeću nakon spremanja.'),
                            ToggleButtons::make('photo_side')->label('Strana fotografije na velikom zaslonu')->options(['left' => 'Lijevo', 'right' => 'Desno'])->inline()->required(),
                            Slider::make('photo_focus_x')->label('Vodoravni fokus')->range(0, 100)->step(1)->tooltips()->required()
                                ->helperText('Pomaknite tako da lica ostanu vidljiva u pregledu za mobitel.'),
                            Slider::make('photo_focus_y')->label('Okomiti fokus')->range(0, 100)->step(1)->tooltips()->required(),
                        ]),
                    ]),
                ]),
                Tab::make('Boje i cvijeće')->columns(['xl' => 2])->components([
                    Group::make([
                        ToggleButtons::make('palette')->label('Boje pozivnice')->inline()->required()
                            ->options([...Arr::map(config('wedding.palettes'), fn (array $p) => $p['label']), 'custom' => 'Vlastite boje']),
                        Section::make('Vlastite boje')->columns(2)->visibleJs(<<<'JS'
                            $get('palette') === 'custom'
                            JS)->components([
                            $this->colorField('primary', 'Glavna boja', 'Naslovi, gumbi i pozadina potvrde dolaska.', ['background' => 'pozadini']),
                            $this->colorField('dark', 'Tamna boja', 'Podnožje i gumb ispod pokazivača.', ['background' => 'pozadini']),
                            $this->colorField('background', 'Pozadina', 'Svijetla boja papira.'),
                            $this->colorField('accent', 'Boja detalja', 'Okvir i linije.'),
                            $this->colorField('text', 'Tekst', null, ['background' => 'pozadini', '#ffffff' => 'bijelim poljima obrasca']),
                        ]),
                        ToggleButtons::make('flower')->label('Cvijeće')->inline()->required()
                            ->options(Arr::map(config('wedding.flowers'), fn (array $f) => $f['label'])),
                        ToggleButtons::make('flower_tone')->label('Boja cvijeća')->inline()->required()->options(config('wedding.flower_tones'))
                            ->helperText('Na tamnim dijelovima stranice cvijeće je uvijek bijelo, da se dobro vidi.')
                            ->visibleJs(<<<'JS'
                            $get('flower') !== 'jasmin'
                            JS),
                    ]),
                    View::make('filament.appearance-preview')->viewData(fn () => [
                        'palettes' => config('wedding.palettes'),
                        'flowers' => Flowers::previews(),
                        'names' => app(Settings::class)->names(),
                        'date' => Settings::formatDate(app(Settings::class)->weddingDate()),
                        'button' => app(Settings::class)->get('hero_button'),
                        'closing' => app(Settings::class)->get('closing_text'),
                    ]),
                ]),
                Tab::make('Raspored dana')->components([
                    Repeater::make('schedule')->hiddenLabel()->columns(2)->addActionLabel('Dodaj događaj')->minItems(1)->reorderableWithButtons()
                        ->itemLabel(fn (array $state) => trim(($state['time'] ?? '').' '.($state['title'] ?? '')) ?: null)
                        ->components([
                            TimePicker::make('time')->label('Vrijeme')->seconds(false)->format('H:i')->required(),
                            TextInput::make('title')->label('Naziv')->required()->maxLength(120),
                            TextInput::make('location')->label('Lokacija')->required()->maxLength(255),
                            TextInput::make('map_url')->label('Poveznica na kartu')->url()->maxLength(1000)
                                ->helperText('Nije obavezno. Ako je prazno, karta se otvara prema lokaciji.'),
                        ]),
                ]),
                Tab::make('Potvrda dolaska')->columns(2)->components([
                    DatePicker::make('rsvp_deadline')->label('Rok prijave')->native(false)->displayFormat('j. n. Y.')->required()->helperText('Obrazac se zatvara tog dana u 23:59.'),
                    TextInput::make('rsvp_text')->label('Tekst uz gumb')->required()->maxLength(255)->helperText('Oznaka {rok} zamjenjuje se datumom roka.'),
                    TextInput::make('room_question')->label('Pitanje o sobi')->required()->maxLength(255)->columnSpanFull(),
                    Textarea::make('success_text')->label('Poruka nakon potvrde dolaska')->required()->maxLength(500),
                    Textarea::make('decline_text')->label('Poruka gostima koji ne dolaze')->required()->maxLength(500),
                    Textarea::make('closed_text')->label('Poruka nakon isteka roka')->required()->maxLength(500),
                    Textarea::make('privacy_text')->label('Obavijest o privatnosti')->required()->maxLength(1000),
                ]),
                Tab::make('Kontakti i završetak')->components([
                    Repeater::make('contacts')->label('Kontakti')->columns(2)->addActionLabel('Dodaj kontakt')->minItems(1)->reorderableWithButtons()->components([
                        TextInput::make('name')->label('Ime')->required()->maxLength(80),
                        TextInput::make('phone')->label('Telefon')->tel()->required()->maxLength(30),
                    ]),
                    Textarea::make('closing_text')->label('Završna poruka')->required()->maxLength(255),
                ]),
            ]),
        ]);
    }

    /** @param  array<string, string>  $against  boje s kojima mora biti čitljiva => naziv podloge u poruci */
    private function colorField(string $key, string $label, ?string $help, array $against = []): ColorPicker
    {
        return ColorPicker::make("palette_custom.{$key}")->label($label)->helperText($help)->required(fn (Get $get) => $get('palette') === 'custom')
            ->rule(fn (Get $get) => function (string $attribute, mixed $value, Closure $fail) use ($get, $against) {
                if ($get('palette') !== 'custom') {
                    return;
                }
                if (! Palette::isHex($value)) {
                    $fail('Upišite boju u obliku #6b1f2e.');

                    return;
                }
                foreach ($against as $other => $name) {
                    $other = Palette::isHex($other) ? $other : $get("palette_custom.{$other}");
                    if (Palette::isHex($other) && Palette::contrast($value, $other) < Palette::MIN_CONTRAST) {
                        $fail("Ova se boja slabo čita na {$name}. Odaberite tamniju nijansu ili svjetliju pozadinu.");

                        return;
                    }
                }
            });
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')->footer([
                Actions::make([Action::make('save')->label('Spremi postavke')->submit('save')->keyBindings(['mod+s'])]),
            ]),
        ]);
    }

    public function save(): void
    {
        $target = (int) $this->form->getState()['table_count'];

        if ($target !== $this->loadedTableCount && app(SeatingService::class)->occupiedTablesLostAt($target)->isNotEmpty()) {
            $this->mountAction('confirmTableRemoval');

            return;
        }

        $this->persist();
    }

    public function confirmTableRemovalAction(): Action
    {
        return Action::make('confirmTableRemoval')
            ->requiresConfirmation()
            ->color('danger')
            ->modalHeading('Ukloniti stolove s gostima?')
            ->modalDescription(function () {
                $tables = app(SeatingService::class)->occupiedTablesLostAt((int) ($this->data['table_count'] ?? 0));

                return 'Uklonit će se i stolovi za kojima sjede gosti: '
                    .$tables->map(fn (WeddingTable $t) => $t->label()." (gostiju: {$t->guests_count})")->implode(', ')
                    .'. Gosti se ne brišu, nego se vraćaju među neraspoređene.';
            })
            ->modalSubmitActionLabel('Ukloni stolove i spremi')
            ->action(fn () => $this->persist(removeOccupied: true));
    }

    private function persist(bool $removeOccupied = false): void
    {
        $state = $this->form->getState();
        $settings = app(Settings::class);
        $photos = app(PhotoProcessor::class);
        $before = Arr::only($settings->all(), ['person_one', 'person_two', 'wedding_date', 'photo_focus_x', 'photo_focus_y', 'palette', 'palette_custom']);

        if ((int) $state['table_count'] !== $this->loadedTableCount) {
            app(SeatingService::class)->resizeTo((int) $state['table_count'], $removeOccupied);
        }

        $values = Arr::only($state, self::KEYS);
        $values['schedule'] = array_values($values['schedule']);
        $values['contacts'] = array_values($values['contacts']);
        $values['photo_focus_x'] = (int) $values['photo_focus_x'];
        $values['photo_focus_y'] = (int) $values['photo_focus_y'];
        $values['default_table_capacity'] = (int) $values['default_table_capacity'];

        // Skrivena polja vlastitih boja mogu biti nedovršena; vrijede samo kad su odabrana.
        if ($values['palette'] !== 'custom') {
            unset($values['palette_custom']);
        }

        $settings->set($values);

        if ($upload = $state['photo_upload'] ?? null) {
            try {
                $photos->replace(Storage::disk('local')->path($upload));
            } catch (Throwable $e) {
                report($e);
                Notification::make()->title('Fotografiju nije moguće obraditi. Ostale su postavke spremljene.')->danger()->persistent()->send();
            } finally {
                Storage::disk('local')->delete($upload);
            }
        } elseif ($before !== Arr::only($settings->all(), array_keys($before)) || ! $settings->get('og_image')) {
            $photos->refreshShareImage();
        }

        $this->fillForm();
        Notification::make()->title('Postavke su spremljene')->success()->send();
    }
}
