<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_number')->unique(); // e.g., ADIN-2026-00014
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->constrained();

            // Step 2: Programme Choices (1 of 2 programmes)
            $table->foreignId('first_choice_programme_id')->constrained('programmes');
            $table->foreignId('second_choice_programme_id')->nullable()->constrained('programmes');
            $table->foreignId('approved_programme_id')->nullable()->constrained('programmes');

            // Step 2: Bio-data & Identity
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 15)->nullable();
            $table->string('nin', 20)->nullable()->index();
            $table->string('state_of_origin')->nullable();
            $table->string('lga')->nullable();
            $table->text('residential_address')->nullable();
            $table->string('next_of_kin_name')->nullable();
            $table->string('next_of_kin_phone', 20)->nullable();
            $table->string('next_of_kin_relationship')->nullable();

            // Step 2: O'Level / Prior Degree Summary (JSON for flexible subject/grade pairs)
            $table->string('entry_mode')->default('UTME'); // UTME, Direct Entry, Postgraduate
            $table->json('qualifications_data')->nullable();

            // Workflow Status & Timeline Tracking
            $table->string('status')->default('draft')->index();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('offered_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('cleared_at')->nullable();
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('application_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('document_type'); // passport, nin, olevel, degree, acceptance_receipt, guarantor_form, attestation
            $table->string('file_path'); // Stored on private local/S3 disk
            $table->string('original_name');
            $table->string('mime_type', 50);
            $table->unsignedInteger('file_size');
            $table->string('status')->default('uploaded'); // uploaded, verified, rejected
            $table->text('rejection_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('clearance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('guarantor_signed')->default(false);
            $table->string('guarantor_name')->nullable();
            $table->string('guarantor_phone', 20)->nullable();
            $table->boolean('attestation_signed')->default(false);

            // Step 6: Video KYC Verification (Manual log by Support)
            $table->boolean('video_kyc_completed')->default(false);
            $table->foreignId('kyc_verified_by')->nullable()->constrained('users');
            $table->timestamp('kyc_verified_at')->nullable();
            $table->text('kyc_notes')->nullable();

            // Step 6: Registry Final Clearance
            $table->foreignId('cleared_by')->nullable()->constrained('users');
            $table->timestamp('cleared_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique(); // Internal unique ref
            $table->string('gateway_reference')->nullable()->index(); // Paystack ref or Remita RRR
            $table->foreignId('user_id')->constrained();
            $table->foreignId('application_id')->constrained();
            $table->foreignId('fee_schedule_id')->constrained();
            $table->string('gateway'); // paystack, remita
            $table->string('payment_type'); // application_fee, acceptance_fee, school_fees
            $table->string('payment_plan')->default('full_100'); // full_100, installment_50, semesterly
            $table->decimal('amount', 12, 2);
            $table->string('status')->default('pending')->index(); // pending, paid, failed
            $table->json('gateway_payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('student_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained();
            $table->foreignId('application_id')->unique()->constrained();
            $table->foreignId('programme_id')->constrained();
            $table->foreignId('entry_session_id')->constrained('academic_sessions');
            $table->string('matric_number')->unique(); // Generated at Step 4 Offer
            $table->unsignedSmallInteger('current_level')->default(100);
            $table->string('academic_status')->default('provisional'); // provisional (at Step 4), active (at Step 7 Enrolled)
            $table->decimal('total_tuition_billed', 12, 2)->default(0);
            $table->decimal('total_tuition_paid', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_records');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('clearance_records');
        Schema::dropIfExists('application_documents');
        Schema::dropIfExists('applications');
    }
};
