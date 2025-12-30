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
            $outputDir = Storage::path('audio/separated/' . $this->recording->id);

            // Créer le répertoire de sortie s'il n'existe pas
            if (!file_exists($outputDir)) {
                mkdir($outputDir, 0755, true);
            }

            // Créer un script Python temporaire
            $pythonScript = $outputDir . '/separate.py';
            $vocalsPath = $outputDir . '/vocals.wav';
            $instrumentalPath = $outputDir . '/no_vocals.wav';

            $pythonCode = <<<PYTHON
import os
os.environ['CUDA_VISIBLE_DEVICES'] = ''  # Forcer CPU
import torch
torch.set_num_threads(2)
import torchaudio

# Vérifier FFmpeg
try:
    torchaudio.set_audio_backend('ffmpeg')
    print('Backend FFmpeg activé')
except Exception as e:
    print(f'Attention: FFmpeg backend pas disponible: {e}')

from demucs import pretrained
from demucs.apply import apply_model

# Charger le modèle
model = pretrained.get_model('htdemucs')
print(f'Modèle chargé: {model}')

# Charger l'audio
waveform, sr = torchaudio.load('{$inputPath}')
print(f'Audio chargé: {waveform.shape}, sr={sr}')

# Séparer avec Demucs
sources = apply_model(model, waveform[None], shifts=0, split=True, overlap=0.25)
print(f'Sources séparées: {sources.shape}')

# Vocaux = 4ème source (no_vocals, drums, bass, vocals)
vocals = sources[0, 3]  # vocals
no_vocals = sources[0, 0]  # no_vocals

# Sauvegarder avec torchaudio
torchaudio.save('{$vocalsPath}', vocals.cpu(), sr, format='wav')
print(f'Vocaux sauvegardés: {$vocalsPath}')
torchaudio.save('{$instrumentalPath}', no_vocals.cpu(), sr, format='wav')
print(f'Instrumental sauvegardé: {$instrumentalPath}')
print('Séparation terminée avec succès!')
PYTHON;

            file_put_contents($pythonScript, $pythonCode);
            
            // Exécuter le script Python
            $command = sprintf(
                'cd %s && CFG_FORCE_WANDB=0 python3 %s 2>&1',
                escapeshellarg($outputDir),
                escapeshellarg('separate.py')
            );
            
            Log::info("Running Demucs separation: {$command}");
            
            $output = shell_exec($command);
            Log::info("Demucs output: {$output}");
            
            // Nettoyer le script temporaire
            if (file_exists($pythonScript)) {
                unlink($pythonScript);
            }
            
            // Vérifier que les fichiers ont été créés
            if (!file_exists($vocalsPath) || !file_exists($instrumentalPath)) {
                throw new \Exception('Demucs separation failed. Files not created. Output: ' . $output);
            }
            
            // Déplacer les fichiers vers le storage Laravel
            $vocalsStoragePath = 'audio/separated/' . $this->recording->id . '_vocals.wav';
            $instrumentalStoragePath = 'audio/separated/' . $this->recording->id . '_instrumental.wav';

            Storage::put($vocalsStoragePath, file_get_contents($vocalsPath));
            Storage::put($instrumentalStoragePath, file_get_contents($instrumentalPath));

            // Nettoyer les fichiers temporaires
            $this->deleteDirectory($outputDir);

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

