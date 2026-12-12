<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->boolean('insight_metrics_required')->default(false);
            $table->unsignedSmallInteger('insight_reminder_hours')->default(12);
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn(['insight_metrics_required', 'insight_reminder_hours']);
        });
    }
};
