<?php

namespace App\Filament\Resources\Rsvps\Pages;

use App\Filament\Resources\Rsvps\RsvpResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRsvp extends CreateRecord
{
    protected static string $resource = RsvpResource::class;

    protected static ?string $title = 'Novi odgovor';

    protected function getRedirectUrl(): string
    {
        return RsvpResource::getUrl();
    }
}
