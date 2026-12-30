<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->foreignId('assigned_adviser_id')
                ->nullable()
                ->after('academic_session_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('assigned_at')
                ->nullable()
                ->after('assigned_adviser_id');

            $table->index(['assigned_adviser_id', 'status']);
        });

        Schema::create('application_assignment_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_adviser_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_adviser_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_by_id')->constrained('users')->cascadeOnDelete();
            $table->string('action', 30); // 'claimed' | 'reassigned'
            $table->string('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_assignment_logs');

        Schema::table('applications', function (Blueprint $table) {
            $table->dropIndex(['assigned_adviser_id', 'status']);
            $table->dropConstrainedForeignId('assigned_adviser_id');
            $table->dropColumn('assigned_at');
        });
    }
};
