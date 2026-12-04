<?php

namespace App\Actions;

use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Create the first Super Admin account from the console.
 *
 * This is bootstrap-only: it refuses once any account holds the canonical
 * SUPER_ADMIN role, including soft-deleted accounts. The canonical role row is
 * the serialization root for every change to the active Super Admin count, so
 * it is locked before the guards run (a no-op on SQLite, real on PostgreSQL).
 */
class ProvisionSuperAdminAction
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(string $name, string $email, string $password): User
    {
        $name = trim($name);
        $email = strtolower(trim($email));

        return DB::transaction(function () use ($name, $email, $password): User {
            $role = Role::query()
                ->where('code', 'SUPER_ADMIN')
                ->where('scope', 'system')
                ->lockForUpdate()
                ->first();

            if ($role === null) {
                throw new RuntimeException(
                    'The canonical SUPER_ADMIN system role is missing. Run RoleSeeder before provisioning.'
                );
            }

            $existingSuperAdmin = User::query()
                ->withTrashed()
                ->where('role_id', $role->id)
                ->lockForUpdate()
                ->first();

            if ($existingSuperAdmin !== null) {
                throw new RuntimeException(
                    "A Super Admin account already exists ({$existingSuperAdmin->email}). Provisioning is only for the first Super Admin; promote further admins through user management."
                );
            }

            $emailTaken = User::query()
                ->withTrashed()
                ->where('email', $email)
                ->lockForUpdate()
                ->exists();

            if ($emailTaken) {
                throw new RuntimeException(
                    'An account with that email already exists. Use a different email address.'
                );
            }

            $user = new User;

            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role_id' => $role->id,
                'account_status' => 'active',
                'email_verified_at' => now(),
                'password_reset_required' => false,
            ])->save();

            $this->auditLogger->log(
                null,
                $user,
                'super_admin.provisioned',
                null,
                [
                    'user_id' => $user->getKey(),
                    'email' => $user->email,
                    'role_code' => $role->code,
                    'account_status' => $user->account_status,
                ],
            );

            return $user;
        });
    }
}
