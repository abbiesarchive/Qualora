<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_study_plans', function (Blueprint $table): void {
            $table->string('preferred_funding')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('user_study_plans', function (Blueprint $table): void {
            $table->dropColumn('preferred_funding');
        });
    }
};
