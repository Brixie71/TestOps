<?php

namespace Tests\Feature\Profile;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_update_their_own_profile_details(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'contact_number' => '09170000000',
            'job_title' => 'Analyst',
            'department' => 'Quality',
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'New Name',
                'contact_number' => '09991234567',
                'job_title' => 'Senior Analyst',
                'department' => 'Engineering',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame('New Name', $user->name);
        $this->assertSame('09991234567', $user->contact_number);
        $this->assertSame('Senior Analyst', $user->job_title);
        $this->assertSame('Engineering', $user->department);

        $audit = AuditLog::query()
            ->where('action', 'user.profile_updated')
            ->where('target_user_id', $user->getKey())
            ->sole();

        $this->assertSame($user->getKey(), $audit->actor_user_id);
        $this->assertSame('Old Name', $audit->before_values['name']);
        $this->assertSame('New Name', $audit->after_values['name']);
        $this->assertSame('Analyst', $audit->before_values['job_title']);
        $this->assertSame('Senior Analyst', $audit->after_values['job_title']);
    }

    public function test_values_are_trimmed_and_blank_optional_fields_become_null(): void
    {
        $user = User::factory()->create([
            'contact_number' => '09170000000',
            'job_title' => 'Analyst',
            'department' => 'Quality',
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => '  Trimmed Name  ',
                'contact_number' => '   ',
                'job_title' => '',
                'department' => '  Engineering  ',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame('Trimmed Name', $user->name);
        $this->assertNull($user->contact_number);
        $this->assertNull($user->job_title);
        $this->assertSame('Engineering', $user->department);
    }

    public function test_the_name_may_be_cleared(): void
    {
        $user = User::factory()->create(['name' => 'Old Name']);

        $this->actingAs($user)
            ->patch(route('profile.update'), ['name' => ''])
            ->assertRedirect(route('profile'))
            ->assertSessionHasNoErrors();

        $this->assertNull($user->refresh()->name);
    }

    public function test_identity_and_security_fields_are_ignored(): void
    {
        $user = User::factory()->create([
            'name' => 'Original Name',
            'job_title' => 'Analyst',
        ]);

        $originalEmail = $user->email;

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Original Name',
                'job_title' => 'Analyst',
                'email' => 'attacker@example.com',
                'account_status' => 'invited',
                'password' => 'Injected#Password1',
                'role_id' => 999,
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame($originalEmail, $user->email);
        $this->assertSame('active', $user->account_status);
        $this->assertNull($user->role_id);
        $this->assertSame('Original Name', $user->name);
    }

    public function test_profile_field_lengths_are_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile'))
            ->patch(route('profile.update'), [
                'name' => str_repeat('a', 256),
                'contact_number' => str_repeat('1', 31),
                'job_title' => str_repeat('b', 101),
                'department' => str_repeat('c', 101),
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors(['name', 'contact_number', 'job_title', 'department']);

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_an_unchanged_submission_writes_no_audit_event(): void
    {
        $user = User::factory()->create([
            'name' => 'Same Name',
            'contact_number' => '09170000000',
            'job_title' => 'Analyst',
            'department' => 'Quality',
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Same Name',
                'contact_number' => '09170000000',
                'job_title' => 'Analyst',
                'department' => 'Quality',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_profile_page_renders_the_editable_details_form(): void
    {
        $user = User::factory()->create([
            'name' => 'Profile Owner',
            'contact_number' => '09170000000',
            'job_title' => 'Analyst',
            'department' => 'Quality',
        ]);

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee(route('profile.update'), false)
            ->assertSee('Profile Owner')
            ->assertSee('09170000000')
            ->assertSee('Analyst')
            ->assertSee('Quality');
    }

    public function test_a_user_can_save_pds_personal_information(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'surname' => 'Dela Cruz',
                'first_name' => 'Juan',
                'middle_name' => 'Santos',
                'name_extension' => 'Jr.',
                'date_of_birth' => '1990-01-15',
                'place_of_birth' => 'Manila',
                'sex_at_birth' => 'male',
                'civil_status' => 'married',
                'height_m' => '1.75',
                'weight_kg' => '68.5',
                'blood_type' => 'O+',
                'umid_id' => 'UMID-1',
                'pagibig_id' => 'PAG-1',
                'philhealth_no' => 'PH-1',
                'phil_sys_no' => 'PSN-1',
                'tin_no' => 'TIN-1',
                'agency_employee_no' => 'EMP-1',
                'citizenship' => 'filipino',
                'residential_house_no' => '12',
                'residential_street' => 'Rizal St.',
                'residential_subdivision' => 'Green Village',
                'residential_barangay' => 'Poblacion',
                'residential_city' => 'Makati',
                'residential_province' => 'Metro Manila',
                'residential_zip' => '1200',
                'telephone_no' => '02-1234567',
                'contact_number' => '09171234567',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame('Dela Cruz', $user->surname);
        $this->assertSame('Juan', $user->first_name);
        $this->assertSame('Santos', $user->middle_name);
        $this->assertSame('Jr.', $user->name_extension);
        $this->assertSame('1990-01-15', $user->date_of_birth);
        $this->assertSame('male', $user->sex_at_birth);
        $this->assertSame('married', $user->civil_status);
        $this->assertEqualsWithDelta(1.75, (float) $user->height_m, 0.001);
        $this->assertEqualsWithDelta(68.5, (float) $user->weight_kg, 0.001);
        $this->assertSame('UMID-1', $user->umid_id);
        $this->assertSame('filipino', $user->citizenship);
        $this->assertSame('Poblacion', $user->residential_barangay);
        $this->assertSame('1200', $user->residential_zip);
        $this->assertSame('02-1234567', $user->telephone_no);
        $this->assertSame('09171234567', $user->contact_number);

        $audit = AuditLog::query()
            ->where('action', 'user.profile_updated')
            ->where('target_user_id', $user->getKey())
            ->sole();

        $this->assertSame('Dela Cruz', $audit->after_values['surname']);
        $this->assertSame('UMID-1', $audit->after_values['umid_id']);
    }

    public function test_the_permanent_address_is_copied_when_marked_the_same_as_residential(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'residential_house_no' => '12',
                'residential_street' => 'Rizal St.',
                'residential_city' => 'Makati',
                'residential_zip' => '1200',
                'permanent_same_as_residential' => 'Y',
                // Submitted values are replaced by the residential address.
                'permanent_house_no' => '99',
                'permanent_city' => 'Cebu',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame('Y', $user->permanent_same_as_residential);
        $this->assertSame('12', $user->permanent_house_no);
        $this->assertSame('Rizal St.', $user->permanent_street);
        $this->assertSame('Makati', $user->permanent_city);
        $this->assertSame('1200', $user->permanent_zip);
    }

    public function test_pds_personal_information_values_are_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile'))
            ->patch(route('profile.update'), [
                'sex_at_birth' => 'unknown',
                'civil_status' => 'complicated',
                'citizenship' => 'martian',
                'date_of_birth' => '15/01/1990',
                'height_m' => '400',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors([
                'sex_at_birth',
                'civil_status',
                'citizenship',
                'date_of_birth',
                'height_m',
            ]);

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_profile_page_renders_the_pds_personal_information_section(): void
    {
        $user = User::factory()->create([
            'surname' => 'Dela Cruz',
            'first_name' => 'Juan',
            'blood_type' => 'O+',
        ]);

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('PDS personal information')
            ->assertSee('Surname')
            ->assertSee('Dela Cruz')
            ->assertSee('PhilSys card number')
            ->assertSee('Residential address')
            ->assertSee('Permanent address')
            ->assertSee('data-flatpickr-min="1900-01-01"', false)
            ->assertSee('flatpickr.min.js', false);
    }

    public function test_guests_cannot_update_a_profile(): void
    {
        $this->patch(route('profile.update'), ['name' => 'Nobody'])
            ->assertRedirect(route('login'));
    }
}
