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
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class SeparateAudioJob implements ShouldQueue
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
            Log::info("Starting audio separation for recording {$this->recording->id}");
            
            $this->recording->update(['status' => 'separating']);

            $inputPath = Storage::path($this->recording->original_file_path);
            $outputDir = Storage::path('audio/separated');

            // Créer le répertoire de sortie s'il n'existe pas
            if (!file_exists($outputDir)) {
                mkdir($outputDir, 0755, true);
            }

            // Commande Demucs pour séparer l'audio
            $process = new Process([
                'python3',
                '-m',
                'demucs',
                '--two-stems=vocals',
                '-o',
                $outputDir,
                $inputPath
            ]);

            $process->setTimeout(3600);
            $process->run();

            if (!$process->isSuccessful()) {
                throw new ProcessFailedException($process);
            }

            // Demucs crée un dossier avec le nom du modèle et du fichier
            $fileName = pathinfo($this->recording->original_file_path, PATHINFO_FILENAME);
            $demucsOutputDir = $outputDir . '/htdemucs/' . $fileName;

            $vocalsPath = $demucsOutputDir . '/vocals.wav';
            $instrumentalPath = $demucsOutputDir . '/no_vocals.wav';

            // Déplacer les fichiers vers le storage Laravel
            $vocalsStoragePath = 'audio/separated/' . $this->recording->id . '_vocals.wav';
            $instrumentalStoragePath = 'audio/separated/' . $this->recording->id . '_instrumental.wav';

            Storage::put($vocalsStoragePath, file_get_contents($vocalsPath));
            Storage::put($instrumentalStoragePath, file_get_contents($instrumentalPath));

            // Nettoyer les fichiers temporaires
            $this->deleteDirectory($outputDir . '/htdemucs');

            $this->recording->update([
                'vocals_file_path' => $vocalsStoragePath,
                'instrumental_file_path' => $instrumentalStoragePath,
                // Marquer comme terminé seulement si la transcription est déjà faite
                'status' => $this->recording->lyrics ? 'completed' : 'transcribed_only'
            ]);

            Log::info("Audio separation completed for recording {$this->recording->id}");

        } catch (\Exception $e) {
            Log::error("Separation error for recording {$this->recording->id}: " . $e->getMessage());
            $this->recording->update([
                'status' => 'failed',
                'error_message' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Supprimer un répertoire et son contenu
     */
    private function deleteDirectory(string $dir): bool
    {
        if (!file_exists($dir)) {
            return true;
        }

        if (!is_dir($dir)) {
            return unlink($dir);
        }

        foreach (scandir($dir) as $item) {
            if ($item == '.' || $item == '..') {
                continue;
            }

            if (!$this->deleteDirectory($dir . DIRECTORY_SEPARATOR . $item)) {
                return false;
            }
        }

        return rmdir($dir);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Separation job failed for recording {$this->recording->id}: " . $exception->getMessage());
        
        $this->recording->update([
            'status' => 'failed',
            'error_message' => 'Separation failed after ' . $this->tries . ' attempts: ' . $exception->getMessage()
        ]);
    }
}

