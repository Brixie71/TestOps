<?php

namespace App\Actions;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Users\UserLifecycleAuthorizer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Update a user's own or administrative profile fields (§3.1, §6.3, §6.5).
 *
 * Only the profile attributes are ever written: the existing name, contact
 * number, job title, and department, plus Section I (Personal Information)
 * of CS Form No. 212, Revised 2026. Email changes, passwords, system roles,
 * and account status have their own approved workflows and can never be
 * changed through this action, even if extra input is submitted.
 *
 * Users may edit their own profile. Editing another account requires the
 * `users.profile.manage` permission and is subject to the protected-target
 * restrictions (a System Admin may never edit a Super Admin or another
 * System Admin). Deactivated accounts must be reactivated first. Every
 * changed field is audited as `user.profile_updated` with before/after
 * snapshots; an unchanged submission writes and audits nothing.
 */
class UpdateUserProfileAction
{
    /**
     * Profile attributes this action is allowed to write.
     *
     * @var array<int, string>
     */
    private const PROFILE_ATTRIBUTES = [
        'name',
        'contact_number',
        'job_title',
        'department',
        'surname',
        'first_name',
        'middle_name',
        'name_extension',
        'date_of_birth',
        'place_of_birth',
        'sex_at_birth',
        'civil_status',
        'civil_status_other',
        'height_m',
        'weight_kg',
        'blood_type',
        'umid_id',
        'pagibig_id',
        'philhealth_no',
        'phil_sys_no',
        'tin_no',
        'agency_employee_no',
        'citizenship',
        'citizenship_basis',
        'citizenship_country',
        'residential_house_no',
        'residential_street',
        'residential_subdivision',
        'residential_barangay',
        'residential_city',
        'residential_province',
        'residential_zip',
        'permanent_same_as_residential',
        'permanent_house_no',
        'permanent_street',
        'permanent_subdivision',
        'permanent_barangay',
        'permanent_city',
        'permanent_province',
        'permanent_zip',
        'telephone_no',
    ];

    /**
     * Measurements compared numerically so decimal formatting differences
     * never register as a change.
     *
     * @var array<int, string>
     */
    private const NUMERIC_ATTRIBUTES = ['height_m', 'weight_kg'];

    /**
     * Residential field => permanent field pairs copied when the PDS form
     * marks the permanent address as the same as the residential address.
     *
     * @var array<string, string>
     */
    private const ADDRESS_PAIRS = [
        'residential_house_no' => 'permanent_house_no',
        'residential_street' => 'permanent_street',
        'residential_subdivision' => 'permanent_subdivision',
        'residential_barangay' => 'permanent_barangay',
        'residential_city' => 'permanent_city',
        'residential_province' => 'permanent_province',
        'residential_zip' => 'permanent_zip',
    ];

    public function __construct(
        private readonly UserLifecycleAuthorizer $authorizer,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException when the target does not exist or is deactivated
     * @throws AuthorizationException when the actor is not authorized
     */
    public function execute(User $actor, User $target, array $attributes): void
    {
        $values = $this->normalize($attributes);

        DB::transaction(function () use ($actor, $target, $values): void {
            // The participants may have been loaded before the transaction;
            // reload them so the checks use current database state.
            $target = User::query()->withTrashed()->find($target->getKey());
            $actor = User::query()->find($actor->getKey());

            if ($actor === null) {
                throw new AuthorizationException(
                    'You are not authorized to edit user profiles.'
                );
            }

            if ($target === null) {
                throw ValidationException::withMessages([
                    'user' => 'This account no longer exists.',
                ]);
            }

            $this->authorizer->assertCanUpdateProfile($actor, $target);

            if ($target->trashed()) {
                throw ValidationException::withMessages([
                    'user' => 'Reactivate this account before editing its profile.',
                ]);
            }

            $beforeValues = $this->snapshot($target);

            $changes = [];

            foreach ($values as $attribute => $value) {
                if ($this->hasChanged($attribute, $target->{$attribute}, $value)) {
                    $changes[$attribute] = $value;
                }
            }

            if ($changes === []) {
                return;
            }

            $target->forceFill($changes)->save();

            $this->auditLogger->log(
                $actor,
                $target,
                'user.profile_updated',
                $beforeValues,
                $this->snapshot($target),
            );
        });
    }

    /**
     * Keep only the approved profile attributes that were actually submitted,
     * trimmed, with blank optional values stored as null. Attributes missing
     * from the input are left untouched, so partial forms (such as the
     * administrative four-field editor) can never erase PDS data.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function normalize(array $attributes): array
    {
        $values = [];

        foreach (self::PROFILE_ATTRIBUTES as $attribute) {
            if (! array_key_exists($attribute, $attributes)) {
                continue;
            }

            $value = $attributes[$attribute];

            if (in_array($attribute, self::NUMERIC_ATTRIBUTES, true)) {
                $values[$attribute] = ($value === null || $value === '')
                    ? null
                    : number_format((float) $value, 2, '.', '');

                continue;
            }

            if ($attribute === 'permanent_same_as_residential') {
                $values[$attribute] = in_array($value, ['Y', '1', 1, true], true) ? 'Y' : 'N';

                continue;
            }

            if (is_string($value)) {
                $value = trim($value);
                $value = $value === '' ? null : $value;
            }

            $values[$attribute] = $value;
        }

        if (($values['permanent_same_as_residential'] ?? null) === 'Y') {
            foreach (self::ADDRESS_PAIRS as $residential => $permanent) {
                $values[$permanent] = $values[$residential] ?? null;
            }
        }

        return $values;
    }

    /**
     * Decimal columns may come back as strings (PostgreSQL) or native
     * numbers (SQLite); compare measurements as floats.
     */
    private function hasChanged(string $attribute, mixed $current, mixed $value): bool
    {
        if (in_array($attribute, self::NUMERIC_ATTRIBUTES, true)) {
            $current = $current === null ? null : (float) $current;
            $value = $value === null ? null : (float) $value;
        }

        return $current !== $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(User $user): array
    {
        $values = [];

        foreach (self::PROFILE_ATTRIBUTES as $attribute) {
            $values[$attribute] = $user->{$attribute};
        }

        return $values;
    }
}
