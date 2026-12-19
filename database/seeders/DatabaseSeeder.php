<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Throwable;

class DatabaseSeeder extends Seeder
{
    /** Safe to run again: existing accounts and dashboard edits are kept. */
    public function run(): void
    {
        foreach (Role::cases() as $role) {
            $this->seedUser($role);
        }

        foreach (['anime:sync' => ['--pages' => 3], 'imdb:sync' => [], 'episodes:sync' => []] as $command => $options) {
            try {
                $this->command->call($command, $options);
            } catch (Throwable $e) {
                // Accounts stay usable when an outside service is down.
                report($e);
                $this->command->warn("{$command} gagal. Jalankan lagi nanti: php artisan {$command}");
            }
        }
    }

    private function seedUser(Role $role): void
    {
        $email = "{$role->value}@oneeku.test";

        if (User::where('email', $email)->exists()) {
            $this->command->line("  {$email} sudah ada, tidak diubah.");

            return;
        }

        // Never a fixed password in the code: take it from .env or make a random one.
        $configured = config('oneeku.seed_password');
        $password = $configured ?: Str::password(16, symbols: false);

        User::create(['name' => $role->label(), 'email' => $email, 'password' => $password, 'role' => $role]);
        $this->command->line("  {$email}  password: ".($configured ? '(SEED_PASSWORD di .env)' : $password));
    }
}
