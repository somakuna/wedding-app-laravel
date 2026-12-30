<?php

namespace App\Providers\Filament;

use App\Http\Controllers\Admin\GuestListController;
use App\Http\Controllers\Admin\SeatingController;
use App\Support\LocalAvatarProvider;
use App\Support\Settings;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Enums\Width;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->profile()
            ->brandName(fn () => app(Settings::class)->names())
            ->favicon(asset('favicon.svg'))
            ->colors([
                // Ručno zadane nijanse: automatska paleta od bordo boje daje ružičaste gumbe.
                'primary' => [
                    50 => '#fbf4f4', 100 => '#f5e6e8', 200 => '#e8c9ce', 300 => '#d39ca6', 400 => '#7a2637', 500 => '#6b1f2e',
                    600 => '#6b1f2e', 700 => '#57182a', 800 => '#45121d', 900 => '#380e17', 950 => '#22070d',
                ],
                'success' => [
                    50 => '#f5f7f1', 100 => '#e8ecdf', 200 => '#d1d9c1', 300 => '#b0bc99', 400 => '#5f6b4c', 500 => '#566043',
                    600 => '#566043', 700 => '#454e36', 800 => '#383f2c', 900 => '#2d3324', 950 => '#181c12',
                ],
            ])
            ->defaultAvatarProvider(LocalAvatarProvider::class)
            ->darkMode(false)
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->pages([Dashboard::class])
            ->authenticatedRoutes(function () {
                Route::prefix('plan-stolova/api')->name('seating.')->controller(SeatingController::class)->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::post('/tables', 'store')->name('tables.store');
                    Route::patch('/tables/{table}', 'update')->name('tables.update');
                    Route::delete('/tables/{table}', 'destroy')->name('tables.destroy');
                    Route::put('/guests/{guest}', 'assign')->name('guests.assign');
                });
                Route::get('popis/{view}/ispis', [GuestListController::class, 'print'])->whereIn('view', ['abecedno', 'stolovi'])->name('list.print');
                Route::get('popis/{view}/excel', [GuestListController::class, 'excel'])->whereIn('view', ['abecedno', 'stolovi'])->name('list.excel');
            })
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
