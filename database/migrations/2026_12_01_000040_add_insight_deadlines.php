<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->json('additional_insight_hours')->nullable();
        });
        Schema::create('publication_insight_deadlines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('offset_hours');
            $table->timestamp('due_at');
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
            $table->unique(['publication_id', 'offset_hours'], 'unique_publication_insight_offset');
            $table->index(['released_at', 'due_at'], 'pending_insight_deadlines');
        });
        Schema::table('publication_insights', function (Blueprint $table) {
            $table->foreignId('insight_deadline_id')->nullable()->unique()
                ->constrained('publication_insight_deadlines')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('publication_insights', function (Blueprint $table) {
            $table->dropForeign(['insight_deadline_id']);
            $table->dropUnique(['insight_deadline_id']);
            $table->dropColumn('insight_deadline_id');
        });
        Schema::dropIfExists('publication_insight_deadlines');
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn('additional_insight_hours');
        });
    }
};
