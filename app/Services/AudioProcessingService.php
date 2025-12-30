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
     * Transcrire l'audio avec Whisper local
     */
    public function transcribeAudio(AudioRecording $recording): string
    {
        try {
            $recording->update(['status' => 'transcribing']);

            $filePath = Storage::path($recording->original_file_path);
            $outputDir = storage_path('app/transcriptions/' . $recording->id);
            
            // Create output directory
            if (!is_dir($outputDir)) {
                mkdir($outputDir, 0755, true);
            }
            
            // Transcription locale avec Whisper (pas d'API OpenAI)
            $command = sprintf(
                'python3 -m whisper %s --model small --language French --output_format json --output_dir %s --word_timestamps True 2>&1',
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
            
            $lyrics = $data['text'] ?? '';
            
            // Nettoyer les fichiers temporaires
            $this->cleanupWhisperTempFiles($outputDir, pathinfo($filePath, PATHINFO_FILENAME));
            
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
     * Nettoyer les fichiers temporaires générés par Whisper
     */
    private function cleanupWhisperTempFiles(string $outputDir, string $baseName): void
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
     * Séparer l'audio en voix et instrumental avec Demucs local
     */
    public function separateAudio(AudioRecording $recording): array
    {
        try {
            $recording->update(['status' => 'separating']);

            $inputPath = Storage::path($recording->original_file_path);
            $outputDir = Storage::path('audio/separated/' . $recording->id);

            // Créer le répertoire de sortie s'il n'existe pas
            if (!file_exists($outputDir)) {
                mkdir($outputDir, 0755, true);
            }

            // Utiliser Demucs avec export vers WAV en utilisant python3 directement
            $command = sprintf(
                'cd %s && CFG_FORCE_WANDB=0 python3 -c "
import os
os.environ[\'CUDA_VISIBLE_DEVICES\"] = \"\"  # Forcer CPU
import torch
torch.set_num_threads(2)
import torchaudio

# Vérifier FFmpeg
try:
    torchaudio.set_audio_backend(\"ffmpeg\")
    print(\'Backend FFmpeg activé\')
except Exception as e:
    print(f\'Attention: FFmpeg backend pas disponible: {e}\')

from demucs import pretrained
from demucs.apply import apply_model

# Charger le modèle
model = demucs.pretrained.get_model(\'htdemucs\')
print(f\'Modèle chargé: {model}\')

# Charger l\'audio
waveform, sr = torchaudio.load(\'%s\')
print(f\'Audio chargé: {waveform.shape}, sr={sr}\')

# Séparer avec Demucs
sources = apply_model(model, waveform[None], shifts=0, split=True, overlap=0.25)
print(f\'Sources: {sources.shape}\')

# Vocaux = 4ème source (no_vocals, drums, bass, vocals)
vocals = sources[0, 3]  # vocals
no_vocals = sources[0, 0]  # no_vocals

# Sauvegarder
vocals_path = \'%s/vocals.wav\'
no_vocals_path = \'%s/no_vocals.wav\'

torchaudio.save(vocals_path, vocals.cpu(), sr)
print(f\'Vocaux sauvegardés: {vocals_path}\')
torchaudio.save(no_vocals_path, no_vocals.cpu(), sr)
print(f\'Instrumental sauvegardé: {no_vocals_path}\')
print(\'Séparation terminée avec succès!\')
" 2>&1',
                escapeshellarg($outputDir),
                escapeshellarg($inputPath),
                escapeshellarg($outputDir),
                escapeshellarg($outputDir)
            );
            
            Log::info("Running Demucs separation: {$command}");
            
            $output = shell_exec($command);
            Log::info("Demucs output: {$output}");
            
            // Vérifier que les fichiers ont été créés
            $vocalsPath = $outputDir . '/vocals.wav';
            $instrumentalPath = $outputDir . '/no_vocals.wav';
            
            if (!file_exists($vocalsPath) || !file_exists($instrumentalPath)) {
                throw new \Exception('Demucs separation failed. Files not created. Output: ' . $output);
            }
            
            // Déplacer les fichiers vers le storage Laravel
            $vocalsStoragePath = 'audio/separated/' . $recording->id . '_vocals.wav';
            $instrumentalStoragePath = 'audio/separated/' . $recording->id . '_instrumental.wav';

            Storage::put($vocalsStoragePath, file_get_contents($vocalsPath));
            Storage::put($instrumentalStoragePath, file_get_contents($instrumentalPath));

            // Nettoyer les fichiers temporaires
            $this->deleteDirectory($outputDir);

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