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
        Schema::table('entries', function (Blueprint $table): void {
            $table->string('og_title')->nullable()->after('og_image');
            $table->text('og_description')->nullable()->after('og_title');
            $table->string('twitter_title')->nullable()->after('og_description');
            $table->text('twitter_description')->nullable()->after('twitter_title');
            $table->string('twitter_image')->nullable()->after('twitter_description');
            $table->string('schema_type')->nullable()->after('twitter_image');
            $table->string('breadcrumb_title')->nullable()->after('schema_type');
            $table->boolean('cornerstone')->default(false)->after('breadcrumb_title');
            $table->boolean('robots_nofollow')->default(false)->after('cornerstone');
            $table->json('robots_advanced')->nullable()->after('robots_nofollow');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entries', function (Blueprint $table): void {
            $table->dropColumn([
                'og_title',
                'og_description',
                'twitter_title',
                'twitter_description',
                'twitter_image',
                'schema_type',
                'breadcrumb_title',
                'cornerstone',
                'robots_nofollow',
                'robots_advanced',
            ]);
        });
    }
};
