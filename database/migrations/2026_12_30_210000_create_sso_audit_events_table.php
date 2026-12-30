<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sso_audit_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('event', 64)->index();
            $table->string('outcome', 32)->index();
            $table->string('reason', 80)->nullable();
            $table->string('subject', 80)->nullable()->index();
            $table->string('client_id', 80)->nullable()->index();
            $table->string('correlation_id', 64)->index();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sso_audit_events');
    }
};
