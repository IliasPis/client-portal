<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Opens an account for a member of the team. There is no public sign-up.
 * The password is asked for and never accepted as an argument, where it
 * would end up in the history of the shell.
 */
#[Signature('portal:staff')]
#[Description('Create an account for a member of the team')]
class CreateStaffAccount extends Command
{
    public function handle(AuditLogger $audit): int
    {
        $name = text('Name', required: true, validate: fn (string $value) => $this->problem('name', $value, ['max:255']));

        $email = text('Email', required: true, validate: fn (string $value) => $this->problem(
            'email',
            $value,
            ['lowercase', 'email', 'max:255', 'unique:users,email'],
        ));

        $role = select('Role', array_column(Role::staffSide(), 'value'), default: Role::Staff->value);

        $password = password('Password', required: true, validate: fn (string $value) => $this->problem(
            'password',
            $value,
            [Password::defaults()],
        ));

        DB::transaction(function () use ($audit, $name, $email, $role, $password): void {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'locale' => config('app.locale'),
            ]);
            $user->markEmailAsVerified();
            $user->assignRole($role);

            $audit->record('staff.created', $user, $email, new: ['role' => $role]);
        });

        $this->components->info("{$email} can sign in now.");

        return self::SUCCESS;
    }

    /** @param  list<mixed>  $rules */
    private function problem(string $field, string $value, array $rules): ?string
    {
        return Validator::make([$field => $value], [$field => $rules])->errors()->first() ?: null;
    }
}
