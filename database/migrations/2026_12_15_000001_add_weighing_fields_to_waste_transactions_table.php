<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('waste_transactions', function (Blueprint $table) {
            $table->decimal('estimated_weight_kg', 10, 2)->nullable()->after('weight_kg');
            $table->timestamp('weighed_at')->nullable()->after('estimated_weight_kg');
            $table->foreignId('weighed_by')->nullable()->after('weighed_at')->constrained('users')->nullOnDelete();
        });

        DB::table('waste_transactions')->update([
            'estimated_weight_kg' => DB::raw('weight_kg'),
        ]);

        DB::table('waste_transactions')
            ->where('status', 'approved')
            ->update(['weighed_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('waste_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('weighed_by');
            $table->dropColumn(['estimated_weight_kg', 'weighed_at']);
        });
    }
};
