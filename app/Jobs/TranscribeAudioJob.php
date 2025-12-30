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
            $outputDir = storage_path('app/transcriptions/' . $this->recording->id);
            
            // Create output directory
            if (!is_dir($outputDir)) {
                mkdir($outputDir, 0755, true);
            }
            
            // Transcription locale avec Whisper (modèle tiny pour CPU + options optimisées)
            $command = sprintf(
                'timeout 600 python3 -m whisper %s --model tiny --language French --output_format json --output_dir %s --word_timestamps True --fp16 False --device cpu --threads 2 2>&1',
                escapeshellarg($filePath),
                escapeshellarg($outputDir)
            );
            
            Log::info("Running local Whisper: {$command}");
            
            $output = shell_exec($command);
            Log::info("Whisper output: {$output}");
            
            // Chercher le fichier JSON généré
            $jsonPath = $outputDir . '/' . pathinfo($filePath, PATHINFO_FILENAME) . '.json';
            
            if (!file_exists($jsonPath)) {
                throw new \Exception('Whisper transcription file not found. Output: ' . $output);
            }
            
            $data = json_decode(file_get_contents($jsonPath), true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Invalid JSON from Whisper: ' . json_last_error_msg());
            }
            
            // Extraire le texte simple
            $lyrics = $data['text'] ?? '';
            
            // Transformer en format avec timestamps par segment
            $linesWithTimestamps = $this->extractLinesWithTimestamps($data);
            
            $this->recording->update([
                'lyrics' => $lyrics,
                'lyrics_with_timestamps' => $linesWithTimestamps,
                'current_line_index' => 0,
            ]);

            // Cleanup temp files
            $this->cleanupTempFiles($outputDir, pathinfo($filePath, PATHINFO_FILENAME));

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
     * Nettoyer les fichiers temporaires générés par Whisper
     */
    private function cleanupTempFiles(string $outputDir, string $baseName): void
    {
        $extensions = ['txt', 'vtt', 'srt', 'tsv'];
        foreach ($extensions as $ext) {
            $file = $outputDir . '/' . $baseName . '.' . $ext;
            if (file_exists($file)) {
                unlink($file);
            }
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

