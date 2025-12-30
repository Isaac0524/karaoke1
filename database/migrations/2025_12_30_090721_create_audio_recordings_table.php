<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audio_recordings', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('original_file_path');
            $table->string('vocals_file_path')->nullable();
            $table->string('instrumental_file_path')->nullable();
            $table->text('lyrics')->nullable();
            $table->enum('status', ['uploaded', 'transcribing', 'separating', 'completed', 'failed'])->default('uploaded');
            $table->text('error_message')->nullable();
            $table->integer('duration')->nullable(); // en secondes
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audio_recordings');
    }
};