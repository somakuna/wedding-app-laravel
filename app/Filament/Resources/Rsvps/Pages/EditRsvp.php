<?php

namespace App\Filament\Resources\Rsvps\Pages;

use App\Filament\Resources\Rsvps\RsvpResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRsvp extends EditRecord
{
    protected static string $resource = RsvpResource::class;

    protected static ?string $title = 'Uredi odgovor';

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->modalDescription('Brišu se odgovor i svi gosti iz njega. Ova se radnja ne može poništiti.')];
    }

    protected function getRedirectUrl(): string
    {
        return RsvpResource::getUrl();
    }
}
