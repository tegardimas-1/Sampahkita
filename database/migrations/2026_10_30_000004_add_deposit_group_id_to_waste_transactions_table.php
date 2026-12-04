<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('waste_transactions', function (Blueprint $table) {
            $table->uuid('deposit_group_id')->nullable()->after('waste_category_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('waste_transactions', function (Blueprint $table) {
            $table->dropIndex(['deposit_group_id']);
            $table->dropColumn('deposit_group_id');
        });
    }
};
