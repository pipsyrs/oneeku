<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateSuperadmin extends Command
{
    protected $signature = 'user:superadmin {email} {--name=Superadmin}';

    protected $description = 'Buat akun superadmin (password diminta secara interaktif)';

    public function handle(): int
    {
        $data = [
            'name' => $this->option('name'),
            'email' => $this->argument('email'),
            'password' => $this->secret('Password (minimal 12 karakter)'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', Password::defaults()],
        ]);

        if ($validator->fails()) {
            array_map($this->components->error(...), $validator->errors()->all());

            return self::FAILURE;
        }

        User::create($data + ['role' => Role::Superadmin]);
        $this->components->info('Akun superadmin dibuat.');

        return self::SUCCESS;
    }
}
