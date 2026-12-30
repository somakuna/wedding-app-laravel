<?php

namespace App\Filament\Pages;

use App\Services\GuestList;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

class GuestListPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Popis gostiju';

    protected static ?string $title = 'Popis gostiju';

    protected static ?string $slug = 'popis-gostiju';

    protected string $view = 'filament.guest-list';

    #[Url(as: 'pogled')]
    public string $mode = 'abecedno';

    public function updatedMode(): void
    {
        $this->mode = $this->mode === 'stolovi' ? 'stolovi' : 'abecedno';
    }

    protected function getViewData(): array
    {
        $byTable = $this->mode === 'stolovi';

        return [
            'byTable' => $byTable,
            'guests' => $byTable ? null : app(GuestList::class)->alphabetical(),
            'groups' => $byTable ? app(GuestList::class)->byTable() : null,
        ];
    }

    protected function getHeaderActions(): array
    {
        $view = fn () => ['view' => $this->mode === 'stolovi' ? 'stolovi' : 'abecedno'];

        return [
            Action::make('print')->label('Ispiši')->icon(Heroicon::OutlinedPrinter)->color('gray')
                ->url(fn () => route('filament.admin.list.print', $view()), shouldOpenInNewTab: true),
            Action::make('excel')->label('Preuzmi Excel')->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn () => route('filament.admin.list.excel', $view())),
        ];
    }
}
