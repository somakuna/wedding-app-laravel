<?php

namespace App\Console\Commands;

use App\Services\PhotoProcessor;
use Illuminate\Console\Command;

class SetPhoto extends Command
{
    protected $signature = 'wedding:photo {path=img/header.jpg : Putanja do fotografije}';

    protected $description = 'Optimizira i postavlja naslovnu fotografiju te izrađuje sliku za dijeljenje';

    public function handle(PhotoProcessor $processor): int
    {
        $path = $this->argument('path');
        $path = is_file($path) ? $path : base_path($path);

        if (! is_file($path)) {
            $this->error('Datoteka ne postoji: '.$path);

            return self::FAILURE;
        }

        $processor->replace($path);
        $this->info('Fotografija je postavljena.');

        return self::SUCCESS;
    }
}
