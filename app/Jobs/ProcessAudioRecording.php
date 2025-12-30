<?php

namespace App\Jobs;

use App\Models\AudioRecording;
use App\Services\AudioProcessingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessAudioRecording implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600; // 1 heure
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public AudioRecording $recording
    ) {}

    /**
     * Execute the job.
     */
    public function handle(AudioProcessingService $audioService): void
    {
        try {
            Log::info("Starting audio processing for recording {$this->recording->id}");
            
            $audioService->processAudio($this->recording);
            
            Log::info("Successfully processed recording {$this->recording->id}");
            
        } catch (\Exception $e) {
            Log::error("Failed to process recording {$this->recording->id}: " . $e->getMessage());
            
            $this->recording->update([
                'status' => 'failed',
                'error_message' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Job failed permanently for recording {$this->recording->id}: " . $exception->getMessage());
        
        $this->recording->update([
            'status' => 'failed',
            'error_message' => 'Job failed after ' . $this->tries . ' attempts: ' . $exception->getMessage()
        ]);
    }
}