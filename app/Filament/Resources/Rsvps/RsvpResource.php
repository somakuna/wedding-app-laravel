<?php

namespace App\Filament\Resources\Rsvps;

use App\Filament\Resources\Rsvps\Pages\CreateRsvp;
use App\Filament\Resources\Rsvps\Pages\EditRsvp;
use App\Filament\Resources\Rsvps\Pages\ListRsvps;
use App\Models\Rsvp;
use App\Services\DuplicateDetector;
use App\Support\NameSearch;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RsvpResource extends Resource
{
    protected static ?string $model = Rsvp::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelopeOpen;

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'odgovor';

    protected static ?string $pluralModelLabel = 'odgovori';

    protected static ?string $navigationLabel = 'Odgovori';

    protected static ?string $slug = 'odgovori';

    public static function form(Schema $schema): Schema
    {
        $attending = fn (Get $get): bool => (bool) $get('attending');

        return $schema->components([
            Section::make('Odgovor')->columns(2)->components([
                TextInput::make('contact_first_name')->label('Ime')->required()->maxLength(80),
                TextInput::make('contact_last_name')->label('Prezime')->required()->maxLength(80),
                ToggleButtons::make('attending')->label('Dolazi na vjenčanje')->boolean('Da', 'Ne')->inline()->required()->default(true)->live()
                    ->helperText('Ako odaberete „Ne”, gosti iz ovog odgovora ostaju zapisani, ali se ne broje i gube mjesto za stolom.')
                    ->columnSpanFull(),
                Textarea::make('admin_note')->label('Napomena administratora')->rows(3)->maxLength(2000)->columnSpanFull(),
            ]),
            Section::make('Gosti i soba')->visible($attending)->components([
                Repeater::make('guests')->hiddenLabel()->relationship()->columns(2)->minItems(1)->live()
                    ->addActionLabel('Dodaj osobu')->reorderable(false)
                    ->itemLabel(fn (array $state): ?string => trim(($state['first_name'] ?? '').' '.($state['last_name'] ?? '')) ?: null)
                    ->components([
                        TextInput::make('first_name')->label('Ime')->required()->maxLength(80),
                        TextInput::make('last_name')->label('Prezime')->required()->maxLength(80),
                    ]),
                ToggleButtons::make('needs_room')->label('Treba sobu')->boolean('Da', 'Ne')->inline()->default(false)->required()->live(),
                TextInput::make('room_guests')->label('Broj osoba za sobu')->integer()->minValue(1)
                    ->maxValue(fn (Get $get): int => max(1, count($get('guests') ?? [])))
                    ->validationMessages(['max' => 'Broj osoba za sobu ne može biti veći od broja gostiju (:max).'])
                    ->visible(fn (Get $get): bool => (bool) $get('needs_room'))
                    ->required(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('submitted_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('guests'))
            ->columns([
                TextColumn::make('contact_last_name')->label('Ime i prezime')->sortable(['contact_last_name', 'contact_first_name'])
                    ->formatStateUsing(fn (Rsvp $record) => $record->contactName())
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $q) => $q
                        ->where(fn (Builder $c) => NameSearch::apply($c, $search, 'contact_first_name', 'contact_last_name'))
                        ->orWhereHas('guests', fn (Builder $g) => NameSearch::apply($g, $search, 'guests.first_name', 'guests.last_name'))))
                    ->weight('medium'),
                IconColumn::make('attending')->label('Dolazi')->boolean()->sortable(),
                TextColumn::make('people')->label('Gosti')->wrap()->extraCellAttributes(['style' => 'min-width: 14rem'])
                    ->state(fn (Rsvp $record) => $record->attending ? $record->guests->map->fullName()->implode(', ') : null)->placeholder('–'),
                TextColumn::make('room_guests')->label('Soba')->formatStateUsing(fn (int $state) => "za {$state}")->placeholder('–')->sortable(),
                TextColumn::make('duplicate')->label('Provjera')->badge()->color('warning')
                    ->state(fn (Rsvp $record) => in_array($record->id, app(DuplicateDetector::class)->rsvpIds(), true) ? 'Mogući duplikat' : null),
                TextColumn::make('admin_note')->label('Napomena')->limit(40)->tooltip(fn (Rsvp $record) => $record->admin_note)->toggleable(),
                TextColumn::make('submitted_at')->label('Poslano')->dateTime('j. n. Y. H:i')->sortable(),
            ])
            ->filters([
                TernaryFilter::make('attending')->label('Dolazak')->placeholder('Svi')->trueLabel('Dolaze')->falseLabel('Ne dolaze'),
                TernaryFilter::make('needs_room')->label('Soba')->placeholder('Svi')->trueLabel('Trebaju sobu')->falseLabel('Ne trebaju sobu'),
                Filter::make('duplicates')->label('Samo mogući duplikati')->toggle()
                    ->query(fn (Builder $query) => $query->whereKey(app(DuplicateDetector::class)->rsvpIds())),
            ])
            ->recordActions([
                Action::make('notDuplicate')->label('Nije duplikat')->icon(Heroicon::OutlinedCheck)->color('gray')
                    ->visible(fn (Rsvp $record) => in_array($record->id, app(DuplicateDetector::class)->rsvpIds(), true))
                    ->action(fn (Rsvp $record) => app(DuplicateDetector::class)->dismiss($record)),
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton()->modalDescription('Brišu se odgovor i svi gosti iz njega. Ova se radnja ne može poništiti.'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->modalDescription('Brišu se odabrani odgovori i svi njihovi gosti. Ova se radnja ne može poništiti.'),
                ]),
            ])
            ->emptyStateHeading('Još nema odgovora')
            ->emptyStateDescription('Odgovori gostiju pojavit će se ovdje čim ih pošalju.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRsvps::route('/'),
            'create' => CreateRsvp::route('/novi'),
            'edit' => EditRsvp::route('/{record}/uredi'),
        ];
    }
}
