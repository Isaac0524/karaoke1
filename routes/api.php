<?php

use App\Http\Controllers\AudioRecordingController;
use Illuminate\Support\Facades\Route;

Route::prefix('audio')->group(function () {
    Route::get('recordings', [AudioRecordingController::class, 'index']);
    Route::post('recordings', [AudioRecordingController::class, 'store']);
    Route::get('recordings/{recording}', [AudioRecordingController::class, 'show']);
    Route::delete('recordings/{recording}', [AudioRecordingController::class, 'destroy']);
    Route::get('recordings/{recording}/status', [AudioRecordingController::class, 'status']);
    Route::get('recordings/{recording}/lyrics-sync', [AudioRecordingController::class, 'getLyricsSync']);
    Route::get('recordings/{recording}/instrumental', [AudioRecordingController::class, 'getInstrumental']);
    Route::get('recordings/{recording}/download/{type}', [AudioRecordingController::class, 'download'])
        ->where('type', 'original|vocals|instrumental');
});
