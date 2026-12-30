<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class SeatingPlan extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Plan stolova';

    protected static ?string $title = 'Plan stolova';

    protected static ?string $slug = 'plan-stolova';

    protected string $view = 'filament.seating-plan';

    public function getHeading(): string
    {
        return '';
    }
}
