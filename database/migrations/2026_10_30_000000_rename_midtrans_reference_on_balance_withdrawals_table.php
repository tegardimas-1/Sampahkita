<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('balance_withdrawals', function (Blueprint $table) {
            $table->renameColumn('midtrans_reference_no', 'payout_reference');
        });
    }

    public function down(): void
    {
        Schema::table('balance_withdrawals', function (Blueprint $table) {
            $table->renameColumn('payout_reference', 'midtrans_reference_no');
        });
    }
};
