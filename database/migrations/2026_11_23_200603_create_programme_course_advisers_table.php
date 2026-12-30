<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('programme_course_advisers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('programme_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('level')->default(100); // 100, 200, 300, 400
            $table->foreignId('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['programme_id', 'level', 'academic_session_id'], 'prog_level_session_adviser_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programme_course_advisers');
    }
};
