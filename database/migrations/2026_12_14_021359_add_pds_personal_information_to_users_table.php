<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Section I (Personal Information) of CS Form No. 212, Revised 2026.
     * Mobile number and e-mail address reuse the account's existing
     * `contact_number` and `email` columns.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('surname', 100)->nullable();
            $table->string('first_name', 100)->nullable();
            $table->string('middle_name', 100)->nullable();
            $table->string('name_extension', 20)->nullable();

            $table->date('date_of_birth')->nullable();
            $table->string('place_of_birth', 255)->nullable();
            $table->string('sex_at_birth', 10)->nullable();
            $table->string('civil_status', 20)->nullable();
            $table->string('civil_status_other', 100)->nullable();

            $table->decimal('height_m', 4, 2)->nullable();
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->string('blood_type', 5)->nullable();

            $table->string('umid_id', 50)->nullable();
            $table->string('pagibig_id', 50)->nullable();
            $table->string('philhealth_no', 50)->nullable();
            $table->string('phil_sys_no', 50)->nullable();
            $table->string('tin_no', 50)->nullable();
            $table->string('agency_employee_no', 50)->nullable();

            $table->string('citizenship', 20)->nullable();
            $table->string('citizenship_basis', 20)->nullable();
            $table->string('citizenship_country', 100)->nullable();

            $table->string('residential_house_no', 100)->nullable();
            $table->string('residential_street', 100)->nullable();
            $table->string('residential_subdivision', 100)->nullable();
            $table->string('residential_barangay', 100)->nullable();
            $table->string('residential_city', 100)->nullable();
            $table->string('residential_province', 100)->nullable();
            $table->string('residential_zip', 10)->nullable();

            $table->char('permanent_same_as_residential', 1)->default('N');

            $table->string('permanent_house_no', 100)->nullable();
            $table->string('permanent_street', 100)->nullable();
            $table->string('permanent_subdivision', 100)->nullable();
            $table->string('permanent_barangay', 100)->nullable();
            $table->string('permanent_city', 100)->nullable();
            $table->string('permanent_province', 100)->nullable();
            $table->string('permanent_zip', 10)->nullable();

            $table->string('telephone_no', 30)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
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
            ]);
        });
    }
};
