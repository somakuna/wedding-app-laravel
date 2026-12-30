<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\SeatingPlan;
use App\Filament\Resources\Guests\GuestResource;
use App\Filament\Resources\Rsvps\RsvpResource;
use App\Services\DuplicateDetector;
use App\Services\WeddingStats;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WeddingOverview extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $s = app(WeddingStats::class)->get();
        $duplicates = count(app(DuplicateDetector::class)->rsvpIds());

        return [
            Stat::make('Odgovori', $s['responses'])->url(RsvpResource::getUrl())
                ->description($duplicates ? "Mogući duplikati: {$duplicates}" : 'Nema mogućih duplikata')->color($duplicates ? 'warning' : 'gray'),
            Stat::make('Gosti koji dolaze', $s['attending'])->url(GuestResource::getUrl()),
            Stat::make('Odbijenice', $s['declined'])->url(RsvpResource::getUrl()),
            Stat::make('Potrebne sobe', $s['rooms'])->description("Ukupno osoba: {$s['room_guests']}"),
            Stat::make('Raspoređeni gosti', $s['seated'])->url(SeatingPlan::getUrl()),
            Stat::make('Neraspoređeni gosti', $s['unseated'])->url(SeatingPlan::getUrl()),
            Stat::make('Slobodna mjesta', $s['free_seats'])->description("Broj stolova: {$s['tables']}")->url(SeatingPlan::getUrl()),
        ];
    }

    protected function getColumns(): int|array|null
    {
        return ['@sm' => 2, '@4xl' => 4];
    }
}
