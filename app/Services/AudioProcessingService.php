<?php

namespace App\Services;

use App\Models\AudioRecording;
use FFMpeg\FFMpeg;
use FFMpeg\Format\Audio\Mp3;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class AudioProcessingService
{
    protected $ffmpeg;

    public function __construct()                                                                   
    {
        $this->ffmpeg = FFMpeg::create([
            'ffmpeg.binaries'  => '/opt/homebrew/bin/ffmpeg',
            'ffprobe.binaries' => '/opt/homebrew/bin/ffprobe',
            'timeout'          => 3600,
            'ffmpeg.threads'   => 12,
        ]);
    }

    /**
     * Convertir l'audio en format compatible (MP3)
     */
    public function convertToMp3(string $inputPath, string $outputPath): void
    {
        $audio = $this->ffmpeg->open($inputPath);
        $format = new Mp3();
        $format->setAudioCodec("libmp3lame");
        $audio->save($format, $outputPath);
    }

    /**
     * Obtenir la durée de l'audio en secondes
     */
    public function getAudioDuration(string $filePath): int
    {
        $audio = $this->ffmpeg->open($filePath);
        return (int) $audio->getStreams()->first()->get('duration');
    }

    /**
     * Transcrire l'audio avec OpenAI Whisper
     */
    public function transcribeAudio(AudioRecording $recording): string
    {
        try {
            $recording->update(['status' => 'transcribing']);

            $filePath = Storage::path($recording->original_file_path);
            
            // Utilisation de l'API OpenAI Whisper
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.openai.api_key'),
            ])
            ->attach('file', file_get_contents($filePath), basename($filePath))
            ->post('https://api.openai.com/v1/audio/transcriptions', [
                'model' => 'whisper-1',
                'language' => 'fr', // Changez selon votre besoin
                'response_format' => 'text',
            ]);

            if ($response->failed()) {
                throw new \Exception('Transcription failed: ' . $response->body());
            }

            $lyrics = $response->body();
            $recording->update(['lyrics' => $lyrics]);

            Log::info("Transcription completed for recording {$recording->id}");
            
            return $lyrics;

        } catch (\Exception $e) {
            Log::error("Transcription error for recording {$recording->id}: " . $e->getMessage());
            $recording->update([
                'status' => 'failed',
                'error_message' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Séparer l'audio en voix et instrumental avec Demucs
     */
    public function separateAudio(AudioRecording $recording): array
    {
        try {
            $recording->update(['status' => 'separating']);

            $inputPath = Storage::path($recording->original_file_path);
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

            $process->setTimeout(3600); // 1 heure timeout
            $process->run();

            if (!$process->isSuccessful()) {
                throw new ProcessFailedException($process);
            }

            // Demucs crée un dossier avec le nom du modèle et du fichier
            $fileName = pathinfo($recording->original_file_path, PATHINFO_FILENAME);
            $demucsOutputDir = $outputDir . '/htdemucs/' . $fileName;

            $vocalsPath = $demucsOutputDir . '/vocals.wav';
            $instrumentalPath = $demucsOutputDir . '/no_vocals.wav';

            // Déplacer les fichiers vers le storage Laravel
            $vocalsStoragePath = 'audio/separated/' . $recording->id . '_vocals.wav';
            $instrumentalStoragePath = 'audio/separated/' . $recording->id . '_instrumental.wav';

            Storage::put($vocalsStoragePath, file_get_contents($vocalsPath));
            Storage::put($instrumentalStoragePath, file_get_contents($instrumentalPath));

            // Nettoyer les fichiers temporaires
            $this->deleteDirectory($outputDir . '/htdemucs');

            $recording->update([
                'vocals_file_path' => $vocalsStoragePath,
                'instrumental_file_path' => $instrumentalStoragePath,
                'status' => 'completed'
            ]);

            Log::info("Audio separation completed for recording {$recording->id}");

            return [
                'vocals' => $vocalsStoragePath,
                'instrumental' => $instrumentalStoragePath
            ];

        } catch (\Exception $e) {
            Log::error("Separation error for recording {$recording->id}: " . $e->getMessage());
            $recording->update([
                'status' => 'failed',
                'error_message' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Traitement complet : transcription + séparation
     */
    public function processAudio(AudioRecording $recording): void
    {
        try {
            // 1. Transcription
            $this->transcribeAudio($recording);

            // 2. Séparation audio
            $this->separateAudio($recording);

            Log::info("Full audio processing completed for recording {$recording->id}");

        } catch (\Exception $e) {
            Log::error("Processing error for recording {$recording->id}: " . $e->getMessage());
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
}