<?php

namespace App\Http\Controllers;

use App\Models\AudioRecording;
use App\Jobs\TranscribeAudioJob;
use App\Jobs\SeparateAudioJob;
use App\Services\AudioProcessingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class AudioRecordingController extends Controller
{
    public function __construct(
        protected AudioProcessingService $audioService
    ) {}

    /**
     * Lister tous les enregistrements
     */
    public function index(): JsonResponse
    {
        $recordings = AudioRecording::latest()->get();
        return response()->json($recordings);
    }

    /**
     * Afficher un enregistrement spécifique
     */
    public function show(AudioRecording $recording): JsonResponse
    {
        return response()->json($recording);
    }

    /**
     * Uploader et traiter un audio (nouveau flux optimisé)
     * 1. Transcription avec timestamps en premier
     * 2. Séparation audio en arrière-plan
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'audio' => 'required|file|max:102400',
            'title' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Sauvegarder le fichier
            $file = $request->file('audio');
            $path = $file->store('audio/originals');

            // Obtenir la durée
            $duration = $this->audioService->getAudioDuration(Storage::path($path));

            // Créer l'enregistrement
            $recording = AudioRecording::create([
                'title' => $request->input('title', $file->getClientOriginalName()),
                'original_file_path' => $path,
                'duration' => $duration,
                'status' => 'uploaded'
            ]);

            // Lancer la transcription EN PREMIER (job synchrone pour avoir les paroles)
            TranscribeAudioJob::dispatch($recording);

            // Lancer la séparation audio EN ARRIÈRE-PLAN (indépendamment)
            SeparateAudioJob::dispatch($recording);

            return response()->json([
                'message' => 'Audio uploaded successfully. Transcription started.',
                'recording' => $recording,
                'has_instrumental' => false,
                'has_lyrics' => false
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to upload audio: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtenir les paroles avec timestamps pour synchronisation
     */
    public function getLyricsSync(AudioRecording $recording): JsonResponse
    {
        return response()->json([
            'id' => $recording->id,
            'lyrics' => $recording->lyrics,
            'lyrics_with_timestamps' => $recording->lyrics_with_timestamps,
            'duration' => $recording->duration,
        ]);
    }

    /**
     * Obtenir l'URL de l'instrumental pour lecture en arrière-plan
     */
    public function getInstrumental(AudioRecording $recording): JsonResponse
    {
        if (!$recording->instrumental_file_path) {
            return response()->json([
                'ready' => false,
                'message' => 'Instrumental not ready yet'
            ], 404);
        }

        return response()->json([
            'ready' => true,
            'url' => route('api.audio.download', ['recording' => $recording, 'type' => 'instrumental'])
        ]);
    }

/**
     * Vérifier le statut du traitement (amélioré)
     */
    public function status(AudioRecording $recording): JsonResponse
    {
        return response()->json([
            'id' => $recording->id,
            'status' => $recording->status,
            'title' => $recording->title,
            'duration' => $recording->duration,
            'has_lyrics' => !empty($recording->lyrics),
            'has_lyrics_sync' => !empty($recording->lyrics_with_timestamps),
            'has_vocals' => !empty($recording->vocals_file_path),
            'has_instrumental' => !empty($recording->instrumental_file_path),
            'error' => $recording->error_message,
        ]);
    }

    /**
     * Télécharger les fichiers séparés
     */
    public function download(AudioRecording $recording, string $type): mixed
    {
        if (!in_array($type, ['original', 'vocals', 'instrumental'])) {
            return response()->json(['error' => 'Invalid type'], 400);
        }

        $filePath = match($type) {
            'original' => $recording->original_file_path,
            'vocals' => $recording->vocals_file_path,
            'instrumental' => $recording->instrumental_file_path,
        };

        if (!$filePath || !Storage::exists($filePath)) {
            return response()->json(['error' => 'File not found'], 404);
        }

        return Storage::download($filePath);
    }

    /**
     * Supprimer un enregistrement
     */
    public function destroy(AudioRecording $recording): JsonResponse
    {
        try {
            // Supprimer les fichiers
            if ($recording->original_file_path) {
                Storage::delete($recording->original_file_path);
            }
            if ($recording->vocals_file_path) {
                Storage::delete($recording->vocals_file_path);
            }
            if ($recording->instrumental_file_path) {
                Storage::delete($recording->instrumental_file_path);
            }

            $recording->delete();

            return response()->json([
                'message' => 'Recording deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to delete recording: ' . $e->getMessage()
            ], 500);
        }
    }
}
