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
        Schema::table('user_videos', function (Blueprint $table) {
            $table->string('subtitles_file')->nullable()->after('file_path');
            $table->string('preview_file')->nullable()->after('subtitles_file');
            $table->text('subtitle_text')->nullable()->after('preview_file');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_videos', function (Blueprint $table) {
            $table->dropColumn(['subtitles_file', 'preview_file', 'subtitle_text']);
        });
    }
};
