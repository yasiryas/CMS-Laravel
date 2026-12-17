<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('entries', function (Blueprint $table) {
            $table->index(['content_type_id', 'status', 'published_at'], 'entries_type_status_published_idx');
            $table->index(['status', 'published_at'], 'entries_status_published_idx');
            $table->index(['slug', 'content_type_id'], 'entries_slug_type_idx');
            $table->index(['author_id', 'status'], 'entries_author_status_idx');
            $table->index('scheduled_at', 'entries_scheduled_at_idx');
            $table->index('deleted_at', 'entries_deleted_at_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entries', function (Blueprint $table) {
            //
        });
    }
};
