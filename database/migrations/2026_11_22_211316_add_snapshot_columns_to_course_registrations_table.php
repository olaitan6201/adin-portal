<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('course_registrations', function (Blueprint $table) {
            $table->unsignedSmallInteger('level')->default(100)->after('semester');
            $table->string('code', 20)->after('level');
            $table->string('title')->after('code');
            $table->unsignedTinyInteger('credit_units')->default(2)->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('course_registrations', function (Blueprint $table) {
            $table->dropColumn(['level', 'code', 'title', 'credit_units']);
        });
    }
};
