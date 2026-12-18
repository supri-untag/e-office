<?php

namespace App\Console\Commands;

use App\Models\Unit;
use App\Models\User;
use Database\Seeders\OfficeSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateOfficeAdmin extends Command
{
    protected $signature = 'eoffice:create-admin {--email=} {--name=} {--generate}';

    protected $description = 'Create an administrator without a default shared password';

    public function handle(): int
    {
        $this->call('db:seed', ['--class' => OfficeSeeder::class, '--force' => true]);
        $email = $this->option('email') ?: $this->ask('Email administrator');
        $name = $this->option('name') ?: $this->ask('Nama administrator');
        $password = $this->option('generate') ? Str::password(20, symbols: false) : $this->secret('Password (minimal 12 karakter, huruf dan angka)');
        $validator = validator(compact('email', 'name', 'password'), ['email' => ['required', 'email', 'unique:users'], 'name' => ['required', 'string', 'max:255'], 'password' => ['required', Password::min(12)->letters()->numbers()]]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }
        $user = User::create(compact('name', 'email', 'password'));
        $user->forceFill(['unit_id' => Unit::where('code', 'FH')->firstOrFail()->id, 'active' => true])->save();
        $user->assignRole('Administrator');
        $this->info('Administrator berhasil dibuat: '.$email);
        if ($this->option('generate')) {
            $this->line('Password awal: '.$password);
        }

        return self::SUCCESS;
    }
}
