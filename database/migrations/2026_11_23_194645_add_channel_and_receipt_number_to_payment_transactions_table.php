<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->string('channel')->nullable()->after('gateway');
            $table->string('receipt_number')->nullable()->unique()->after('gateway_reference');
        });

        // Backfill receipt_number for any already-verified payments
        DB::table('payment_transactions')
            ->where('status', 'success')
            ->whereNull('receipt_number')
            ->orderBy('id')
            ->get(['id', 'paid_at'])
            ->each(function ($row) {
                $year = $row->paid_at ? date('Y', strtotime($row->paid_at)) : date('Y');
                $receipt = 'RCP-' . $year . '-' . str_pad((string)$row->id, 6, '0', STR_PAD_LEFT);

                DB::table('payment_transactions')
                    ->where('id', $row->id)
                    ->update(['receipt_number' => $receipt]);
            });
    }

    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropUnique(['receipt_number']);
            $table->dropColumn(['channel', 'receipt_number']);
        });
    }
};
