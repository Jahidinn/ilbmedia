<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->boolean('allow_ilb')->default(true);
            $table->boolean('allow_invite')->default(true);
            $table->unsignedTinyInteger('max_tags')->default(5);
            $table->unsignedTinyInteger('max_collaborators')->default(2);
        });
        Schema::table('order_items', fn (Blueprint $table) => $table->unsignedSmallInteger('shared_gallery_sequence')->default(1));
        Schema::table('publications', function (Blueprint $table) {
            $table->string('posting_method', 12)->default('ilb');
            $table->json('tag_handles')->nullable();
            $table->json('collaborators')->nullable();
            $table->boolean('collaborators_sent')->default(false);
            $table->string('sender_handle', 30)->nullable();
            $table->string('invite_status', 16)->nullable();
            $table->string('invite_url')->nullable();
            $table->text('invite_note')->nullable();
            $table->boolean('multiple_captions')->default(false);
            $table->json('slide_captions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('publications', fn (Blueprint $table) => $table->dropColumn([
            'posting_method', 'tag_handles', 'collaborators', 'collaborators_sent', 'sender_handle',
            'invite_status', 'invite_url', 'invite_note', 'multiple_captions', 'slide_captions',
        ]));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('shared_gallery_sequence'));
        Schema::table('packages', fn (Blueprint $table) => $table->dropColumn(['allow_ilb', 'allow_invite', 'max_tags', 'max_collaborators']));
    }
};
