<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {--name= : Ime administratora} {--email= : E-mail za prijavu}';

    protected $description = 'Stvara administratora (lozinka se unosi skriveno)';

    public function handle(): int
    {
        $data = [
            'name' => $this->option('name') ?: $this->ask('Ime'),
            'email' => $this->option('email') ?: $this->ask('E-mail'),
            'password' => $this->secret('Lozinka (najmanje 10 znakova, slova i brojke)'),
        ];
        $data['password_confirmation'] = $this->secret('Ponovite lozinku');

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create($validator->safe()->only(['name', 'email', 'password']));
        $this->info('Administrator je stvoren. Prijava: '.url('/admin'));

        return self::SUCCESS;
    }
}
