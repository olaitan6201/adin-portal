<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cohorts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // e.g., "Cohort 1", "Cohort 2"
            $table->string('code', 20); // e.g., "C1", "C2"
            $table->date('application_opens_at')->nullable();
            $table->date('application_closes_at')->nullable();
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->unique(['academic_session_id', 'code']);
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->foreignId('cohort_id')->nullable()->after('academic_session_id')
                ->constrained()->nullOnDelete();
        });

        Schema::table('student_records', function (Blueprint $table) {
            $table->foreignId('cohort_id')->nullable()->after('entry_session_id')
                ->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('student_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cohort_id');
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cohort_id');
        });

        Schema::dropIfExists('cohorts');
    }
};
