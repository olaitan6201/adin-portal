<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('faculties', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code', 10)->unique(); // e.g., SCI, ART, MGT
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faculty_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 10)->unique(); // e.g., CSC, ACC
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('programmes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // e.g., B.Sc. Computer Science
            $table->string('code', 15)->unique(); // Used in Matric No.
            $table->string('award_type'); // B.Sc., B.A., PGD, M.Sc.
            $table->unsignedTinyInteger('duration_years')->default(4);
            $table->text('entry_requirements')->nullable();
            $table->boolean('is_open_for_admission')->default(true);
            $table->timestamps();
        });

        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // e.g., 2026/2027
            $table->string('short_year', 4); // e.g., 26 (for Matric No.)
            $table->boolean('is_current')->default(false);
            $table->boolean('admissions_open')->default(true);
            $table->timestamps();
        });

        Schema::create('fee_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('programme_id')->nullable()->constrained()->cascadeOnDelete(); // null = applies to all programmes
            $table->string('payment_type'); // application_fee, acceptance_fee, school_fees
            $table->string('payment_plan')->default('full_100'); // full_100, installment_50, semesterly
            $table->decimal('amount', 12, 2);
            $table->string('remita_service_type_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_schedules');
        Schema::dropIfExists('academic_sessions');
        Schema::dropIfExists('programmes');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('faculties');
    }
};
