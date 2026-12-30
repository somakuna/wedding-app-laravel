<?php

namespace App\Filament\Resources\Guests;

use App\Filament\Resources\Guests\Pages\ManageGuests;
use App\Filament\Resources\Rsvps\RsvpResource;
use App\Models\Guest;
use App\Models\WeddingTable;
use App\Services\SeatingService;
use App\Support\NameSearch;
use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class GuestResource extends Resource
{
    protected static ?string $model = Guest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'gost';

    protected static ?string $pluralModelLabel = 'gosti';

    protected static ?string $navigationLabel = 'Gosti';

    protected static ?string $slug = 'gosti';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('first_name')->label('Ime')->required()->maxLength(80),
            TextInput::make('last_name')->label('Prezime')->required()->maxLength(80),
            Select::make('wedding_table_id')->label('Stol')->placeholder('Neraspoređen')->live()->columnSpanFull()
                ->options(fn () => WeddingTable::withCount('guests')->orderBy('number')->get()
                    ->mapWithKeys(fn (WeddingTable $t) => [$t->id => $t->label()." ({$t->guests_count}/{$t->capacity})"]))
                ->disabled(fn (?Guest $record) => $record !== null && ! $record->isAttending())
                ->rule(fn (Get $get, ?Guest $record): Closure => function (string $attribute, $value, Closure $fail) use ($get, $record) {
                    if (self::wouldOverfill($value, $record) && ! $get('allow_over_capacity')) {
                        $fail('Stol je pun. Potvrdite prekoračenje ili odaberite drugi stol.');
                    }
                }),
            Checkbox::make('allow_over_capacity')->label('Stol je pun. Ipak smjesti gosta za ovaj stol.')->columnSpanFull()
                ->visible(fn (Get $get, ?Guest $record) => self::wouldOverfill($get('wedding_table_id'), $record)),
        ]);
    }

    private static function wouldOverfill(mixed $tableId, ?Guest $guest): bool
    {
        if (blank($tableId) || $guest?->wedding_table_id === (int) $tableId) {
            return false;
        }

        $table = WeddingTable::withCount('guests')->find($tableId);

        return $table !== null && $table->guests_count >= $table->capacity;
    }

    /** Sprema gosta; raspored uvijek ide kroz SeatingService zbog zaključavanja i kapaciteta. */
    public static function save(Guest $guest, array $data): Guest
    {
        return DB::transaction(function () use ($guest, $data) {
            $guest->fill(Arr::only($data, ['first_name', 'last_name']))->save();

            if (array_key_exists('wedding_table_id', $data)) {
                app(SeatingService::class)->assign($guest, $data['wedding_table_id'] ? (int) $data['wedding_table_id'] : null, (bool) ($data['allow_over_capacity'] ?? false));
            }

            return $guest;
        });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('last_name')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['rsvp', 'weddingTable']))
            ->columns([
                TextColumn::make('last_name')->label('Prezime')->sortable(['last_name', 'first_name'])->weight('medium')
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $q) => NameSearch::apply($q, $search, 'guests.first_name', 'guests.last_name'))),
                TextColumn::make('first_name')->label('Ime')->sortable(),
                TextColumn::make('weddingTable.number')->label('Stol')->badge()->placeholder('Neraspoređen')
                    ->formatStateUsing(fn (Guest $record) => $record->weddingTable->label())
                    ->sortable(),
                IconColumn::make('coming')->label('Dolazi')->boolean()->state(fn (Guest $record) => $record->isAttending()),
                TextColumn::make('rsvp.contact_last_name')->label('Prijavio')->placeholder('Ručno dodan')
                    ->formatStateUsing(fn (Guest $record) => $record->rsvp->contactName())
                    ->url(fn (Guest $record) => $record->rsvp_id ? RsvpResource::getUrl('edit', ['record' => $record->rsvp_id]) : null),
            ])
            ->filters([
                SelectFilter::make('wedding_table_id')->label('Stol')->multiple()
                    ->options(fn () => WeddingTable::orderBy('number')->get()->mapWithKeys(fn (WeddingTable $t) => [$t->id => $t->label()])),
                TernaryFilter::make('seated')->label('Raspored')->placeholder('Svi')->trueLabel('Raspoređeni')->falseLabel('Neraspoređeni')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('wedding_table_id'),
                        false: fn (Builder $query) => $query->whereNull('wedding_table_id')->attending(),
                    ),
                TernaryFilter::make('source')->label('Izvor')->placeholder('Svi')->trueLabel('Iz odgovora')->falseLabel('Ručno dodani')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('rsvp_id'),
                        false: fn (Builder $query) => $query->whereNull('rsvp_id'),
                    ),
                TernaryFilter::make('coming')->label('Dolazak')->placeholder('Svi')->trueLabel('Dolaze')->falseLabel('Odustali')
                    ->queries(
                        true: fn (Builder $query) => $query->attending(),
                        false: fn (Builder $query) => $query->whereHas('rsvp', fn (Builder $r) => $r->where('attending', false)),
                    ),
            ])
            ->recordActions([
                EditAction::make()->modalHeading('Uredi gosta')->using(fn (Guest $record, array $data) => self::save($record, $data)),
                DeleteAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->emptyStateHeading('Još nema gostiju')
            ->emptyStateDescription('Gosti se dodaju iz odgovora ili ručno.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageGuests::route('/')];
    }
}
