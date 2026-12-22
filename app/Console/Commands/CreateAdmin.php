<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('varatiya:create-admin')]
#[Description('Create an approved, email-verified admin account (interactive)')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $name = text(
            label: 'Name',
            required: true,
            validate: fn (string $value): ?string => mb_strlen(trim($value)) > 100 ? 'At most 100 characters.' : null,
        );

        $email = strtolower(trim(text(
            label: 'Email',
            required: true,
            validate: fn (string $value): ?string => $this->validateEmail($value),
        )));

        $password = password(
            label: 'Password',
            required: true,
            validate: fn (string $value): ?string => $this->validatePassword($value),
        );

        $confirmation = password(label: 'Confirm password', required: true);

        if (! hash_equals($password, $confirmation)) {
            $this->error('The passwords do not match. Nothing was created.');

            return self::FAILURE;
        }

        if ($this->validateEmail($email) !== null) {
            $this->error('An account with this email already exists.');

            return self::FAILURE;
        }

        $admin = DB::transaction(function () use ($name, $email, $password): User {
            $user = new User([
                'name' => trim($name),
                'email' => $email,
                'password' => $password,
                'locale' => config('varatiya.default_locale'),
            ]);
            $user->forceFill([
                'status' => UserStatus::Approved,
                'email_verified_at' => now(),
                'approved_at' => now(),
            ])->save();
            $user->assignRole(UserRole::Admin);

            ActivityLogger::log(null, 'user.admin_created', $user);

            return $user;
        });

        $this->info("Admin {$admin->email} created. Sign in at /admin/login.");

        return self::SUCCESS;
    }

    private function validateEmail(string $value): ?string
    {
        $validator = Validator::make(
            ['email' => strtolower(trim($value))],
            ['email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')]],
        );

        return $validator->fails() ? (string) $validator->errors()->first('email') : null;
    }

    private function validatePassword(string $value): ?string
    {
        $validator = Validator::make(['password' => $value], ['password' => ['required', Password::defaults()]]);

        return $validator->fails() ? (string) $validator->errors()->first('password') : null;
    }
}
