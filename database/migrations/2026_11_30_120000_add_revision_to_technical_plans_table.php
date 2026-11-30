<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which save of its content a plan is at, so a printed or shared copy can be
 * told apart from the plan as it stands on the server. Every plan written
 * before this starts at 1. The design is in
 * docs/adr/0004-guarding-against-unsaved-plan-copies.md.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('technical_plans', function (Blueprint $table) {
            $table->unsignedInteger('revision')->default(1)->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('technical_plans', function (Blueprint $table) {
            $table->dropColumn('revision');
        });
    }
};
