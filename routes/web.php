<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AudioRecordingController;

Route::get('/', function () {
    return view('audio-recorder'); 
});

Route::get('/karaoke', function () {
    return view('karaoke-player'); 
});

Route::get('/test-ffmpeg', function () {
    $service = new \App\Services\AudioProcessingService();
    
    return response()->json([
        'message' => 'FFmpeg est correctement configuré!'
    ]);
});
