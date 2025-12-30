<?php

namespace App\Jobs;

use App\Models\AudioRecording;
use App\Services\AudioProcessingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class TranscribeAudioJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 1800; // 30 minutes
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
            Log::info("Starting transcription for recording {$this->recording->id}");
            
            $this->recording->update(['status' => 'transcribing']);

            $filePath = Storage::path($this->recording->original_file_path);
            
            // Transcription avec timestamps détaillés via OpenAI Whisper
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.openai.api_key'),
            ])
            ->attach('file', file_get_contents($filePath), basename($filePath))
            ->post('https://api.openai.com/v1/audio/transcriptions', [
                'model' => 'whisper-1',
                'language' => 'fr',
                'response_format' => 'verbose_json',
                'timestamp_granularities[]' => 'word',
            ]);

            if ($response->failed()) {
                throw new \Exception('Transcription failed: ' . $response->body());
            }

            $data = $response->json();
            
            // Extraire le texte simple
            $lyrics = $data['text'];
            
            // Transformer en format avec timestamps par ligne (phrase)
            $linesWithTimestamps = $this->extractLinesWithTimestamps($data);
            
            $this->recording->update([
                'lyrics' => $lyrics,
                'lyrics_with_timestamps' => $linesWithTimestamps,
                'current_line_index' => 0,
            ]);

            Log::info("Transcription completed for recording {$this->recording->id}");

        } catch (\Exception $e) {
            Log::error("Transcription error for recording {$this->recording->id}: " . $e->getMessage());
            $this->recording->update([
                'status' => 'failed',
                'error_message' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Extraire les lignes avec timestamps depuis la réponse Whisper
     */
    private function extractLinesWithTimestamps(array $data): array
    {
        $lines = [];
        
        if (!isset($data['segments'])) {
            return $lines;
        }

        foreach ($data['segments'] as $segment) {
            $lines[] = [
                'text' => trim($segment['text']),
                'start' => (float) $segment['start'],
                'end' => (float) $segment['end'],
            ];
        }

        return $lines;
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Transcription job failed for recording {$this->recording->id}: " . $exception->getMessage());
        
        $this->recording->update([
            'status' => 'failed',
            'error_message' => 'Transcription failed after ' . $this->tries . ' attempts: ' . $exception->getMessage()
        ]);
    }
}

