<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** The only way to get a super admin: no web request can create one. */
class MakeSuperAdmin extends Command
{
    protected $signature = 'users:super-admin {email : New or existing account} {--name= : Name for a new account}';

    protected $description = 'Make an account the platform super admin (it leaves its company)';

    public function handle(): int
    {
        $email = Str::lower($this->argument('email'));
        $user  = User::where('email', $email)->first();

        if (! $user) {
            $password = (string) $this->secret('Password (at least 8 characters)');

            if (strlen($password) < 8) {
                $this->error('The password is too short.');

                return self::FAILURE;
            }

            $user = new User(['name' => $this->option('name') ?: 'Super Admin', 'email' => $email, 'password' => $password]);
        }

        // company_id is never mass assignable.
        $user->forceFill(['company_id' => null, 'role' => UserRole::SuperAdmin, 'deactivated_at' => null])->save();

        $this->info("{$email} is now the super admin.");

        return self::SUCCESS;
    }
}
