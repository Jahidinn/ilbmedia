<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_access_tokens', function (Blueprint $table) {
            $table->string('purpose')->default('order');
        });
        Schema::table('publications', function (Blueprint $table) {
            $table->text('caption_override')->nullable();
            $table->json('poster_ids')->nullable();
            $table->string('participant_handle', 30)->nullable();
            $table->boolean('participant_tagged')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('publications', fn (Blueprint $table) => $table->dropColumn([
            'caption_override', 'poster_ids', 'participant_handle', 'participant_tagged',
        ]));
        Schema::table('order_access_tokens', fn (Blueprint $table) => $table->dropColumn('purpose'));
    }
};
