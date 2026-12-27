<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('admin:create')]
#[Description('Create the admin account, or change its email and password')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $admin = User::query()->first();

        if ($admin !== null && ! $this->confirm('An admin account already exists. Replace its email and password?')) {
            return self::SUCCESS;
        }

        $input = [
            'email' => Str::lower(trim((string) $this->ask('Email'))),
            'password' => (string) $this->secret('Password (at least 10 characters)'),
            'password_confirmation' => (string) $this->secret('Repeat password'),
        ];

        $validator = Validator::make($input, [
            'email' => ['required', 'email', 'max:255'],
            // bcrypt ignores everything after 72 bytes.
            'password' => ['required', 'string', 'min:10', 'max:72', 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $isNew = $admin === null;
        $admin ??= new User;
        $admin->fill(['email' => $input['email'], 'password' => $input['password']])->save();

        $this->info($isNew ? 'Admin account created. You can now log in.' : 'Admin account updated.');

        return self::SUCCESS;
    }
}
