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
        Schema::table('audio_recordings', function (Blueprint $table) {
            // Ajouter les nouveaux champs pour les paroles synchronisées
            $table->json('lyrics_with_timestamps')->nullable()->after('lyrics');
            $table->unsignedInteger('current_line_index')->default(0)->after('lyrics_with_timestamps');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('audio_recordings', function (Blueprint $table) {
            $table->dropColumn('lyrics_with_timestamps');
            $table->dropColumn('current_line_index');
        });
    }
};

