<?php

namespace App\Console\Commands;

use App\Actions\ProvisionSuperAdminAction;
use App\Services\Auth\PasswordPolicy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/**
 * Bootstrap the first Super Admin account.
 *
 * Interactive by default. For automated provisioning, pass --name and --email
 * and pipe the password through --password-stdin so it never appears in the
 * process list.
 */
class ProvisionSuperAdminCommand extends Command
{
    protected $signature = 'super-admin:provision
        {--name= : Full name for the first Super Admin}
        {--email= : Email address for the first Super Admin}
        {--password-stdin : Read the initial password from standard input instead of prompting}';

    protected $description = 'Create the first Super Admin account (bootstrap only)';

    public function handle(ProvisionSuperAdminAction $action): int
    {
        $name = trim((string) $this->option('name'));
        $email = trim((string) $this->option('email'));

        if ($name === '') {
            if (! $this->input->isInteractive()) {
                $this->error('The --name option is required when running non-interactively.');

                return self::FAILURE;
            }

            $name = trim((string) $this->ask('Full name'));
        }

        if ($email === '') {
            if (! $this->input->isInteractive()) {
                $this->error('The --email option is required when running non-interactively.');

                return self::FAILURE;
            }

            $email = trim((string) $this->ask('Email address'));
        }

        $password = $this->resolvePassword();

        if ($password === null) {
            return self::FAILURE;
        }

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'password' => ['required', 'string', 'max:64', new PasswordPolicy],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        try {
            $user = $action->execute($name, $email, $password);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Super Admin provisioned: {$user->email} (user #{$user->getKey()}).");
        $this->line('Share the initial password through a secure channel; it is not stored or shown again.');

        return self::SUCCESS;
    }

    /**
     * Prompt for the password, or read one line from standard input.
     */
    private function resolvePassword(): ?string
    {
        if ($this->option('password-stdin')) {
            $password = rtrim((string) fgets(STDIN), "\r\n");

            if ($password === '') {
                $this->error('No password was received on standard input.');

                return null;
            }

            return $password;
        }

        if (! $this->input->isInteractive()) {
            $this->error('The --password-stdin option is required when running non-interactively.');

            return null;
        }

        $password = (string) $this->secret('Password');
        $confirmation = (string) $this->secret('Confirm password');

        if ($password !== $confirmation) {
            $this->error('The password confirmation does not match.');

            return null;
        }

        return $password;
    }
}
