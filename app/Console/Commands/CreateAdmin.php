<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {--name= : Ime administratora} {--email= : E-mail za prijavu} {--generate : Izradi nasumičnu lozinku i ispiši je (za hosting bez Terminala)}';

    protected $description = 'Stvara administratora (lozinka se unosi skriveno)';

    public function handle(): int
    {
        $data = [
            'name' => $this->option('name') ?: $this->ask('Ime'),
            'email' => $this->option('email') ?: $this->ask('E-mail'),
        ];
        $generated = $this->option('generate') ? Str::password(18, symbols: false) : null;
        $data['password'] = $generated ?? $this->secret('Lozinka (najmanje 10 znakova, slova i brojke)');
        $data['password_confirmation'] = $generated ?? $this->secret('Ponovite lozinku');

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

        if ($generated) {
            $this->line('E-mail: '.$data['email']);
            $this->line('Lozinka: '.$generated);
            $this->line('Nakon prve prijave promijenite je u svom profilu.');
        }

        return self::SUCCESS;
    }
}
