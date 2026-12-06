<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which plan a plan was started as a copy of. Kept loose: the plan copied
     * from can be deleted with its night, and the copy outlives it.
     */
    public function up(): void
    {
        Schema::table('technical_plans', function (Blueprint $table) {
            $table->foreignId('copied_from_plan_id')
                ->nullable()
                ->after('performance_id')
                ->constrained('technical_plans')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('technical_plans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('copied_from_plan_id');
        });
    }
};
