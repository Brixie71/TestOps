<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('test_case_attachments', function (Blueprint $table) {
            $table->id();
            // Attachments belong to the case: deleting the case deletes them.
            $table->foreignId('test_case_id')->constrained()->cascadeOnDelete();
            // The client filename is display data only; files are stored
            // under a generated path and never at the submitted name.
            $table->string('original_name');
            $table->string('path');
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('size');
            // Authorship survives account deletion through the nullable link.
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('test_case_attachments');
    }
};
