<?php

namespace App\Providers;

use App\Services\DuplicateDetector;
use App\Support\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Settings::class);
        $this->app->scoped(DuplicateDetector::class);
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:20480']]);

        RateLimiter::for('rsvp', function (Request $request) {
            $tooMany = fn () => response()->json(
                ['message' => 'Previše pokušaja u kratkom vremenu. Pričekajte minutu i pokušajte ponovno.'],
                429,
            );

            return [
                Limit::perMinute(10)->by('min:'.$request->ip())->response($tooMany),
                Limit::perHour(60)->by('hour:'.$request->ip())->response($tooMany),
            ];
        });
    }
}
