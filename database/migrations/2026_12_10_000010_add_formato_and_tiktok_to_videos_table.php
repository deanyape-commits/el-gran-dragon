<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->string('formato')->default('horizontal')->after('tipo'); // horizontal (16:9) | vertical (9:16)
            $table->string('tiktok_id', 30)->nullable()->after('youtube_id');
        });
    }

    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['formato', 'tiktok_id']);
        });
    }
};
