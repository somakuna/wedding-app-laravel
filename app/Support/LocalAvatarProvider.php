<?php

namespace App\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/** Inicijali kao ugrađeni SVG; zadani Filamentov servis slao bi imena trećoj strani. */
class LocalAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $initials = collect(preg_split('/\s+/u', trim(Filament::getNameForDefaultAvatar($record))))
            ->take(2)->map(fn (string $w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');

        return 'data:image/svg+xml;base64,'.base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#6B1F2E"/><text x="32" y="41" font-family="sans-serif" font-size="25" fill="#FAF5EC" text-anchor="middle">'.e($initials).'</text></svg>'
        );
    }
}
