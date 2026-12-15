<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\Club;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdmin extends Command
{
    protected $signature = 'nutmeg:create-admin';

    protected $aliases = ['gbarc:create-admin'];

    protected $description = 'Create a platform administrator account (you type the password; it is never stored in plain text)';

    public function handle(): int
    {
        $name = text('Full name', required: true);
        $callsign = strtoupper(text('Callsign', placeholder: 'e.g. W1ABC'));
        $email = strtolower(text('Email (used to sign in)', required: true, validate: fn ($v) => filter_var($v, FILTER_VALIDATE_EMAIL) ? (User::where('email', strtolower($v))->exists() ? 'That email already has an account.' : null) : 'Enter a valid email.'));

        $password = password('Password (12+ characters, upper & lower case, a number)', required: true, validate: function ($v) {
            $v = Validator::make(['password' => $v], ['password' => [Password::defaults()]]);

            return $v->fails() ? $v->errors()->first('password') : null;
        });
        $confirm = password('Confirm password', required: true);
        if ($password !== $confirm) {
            $this->error('Passwords did not match. Nothing was created.');

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'callsign' => $callsign ?: null,
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);
        $user->forceFill(['email_verified_at' => now(), 'is_super_admin' => true])->save();

        // Platform admins can open every club; also list them as admin of the first club.
        if ($club = Club::orderBy('id')->first()) {
            $club->users()->syncWithoutDetaching([$user->id => ['role' => Role::Admin->value]]);
        }

        $this->info("Platform admin account created for {$user->name}. Sign in and you'll be asked to set up two-factor authentication.");

        return self::SUCCESS;
    }
}
