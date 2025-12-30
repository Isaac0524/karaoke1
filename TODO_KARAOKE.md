# TODO - Karaoké avec paroles synchronisées

## Backend
- [x] 1. Modifier AudioRecording.php (Model) - Ajouter nouveaux champs
- [x] 2. Créer TranscribeAudioJob.php - Transcription avec timestamps
- [x] 3. Créer SeparateAudioJob.php - Séparation audio
- [x] 4. Modifier AudioRecordingController.php - Nouvelles API
- [x] 5. Mettre à jour routes/api.php
- [x] 6. Créer migration pour les nouveaux champs

## Frontend
- [x] 7. Créer nouveau lecteur karaoké (karaoke-player.blade.php)
- [x] 8. Implémenter lecture paroles synchronisées
- [x] 9. Ajouter lecteur instrumental en background
- [x] 10. Notifications lors de la séparation terminée
- [x] 11. Ajouter route /karaoke dans web.php

## Comment utiliser:
1. Aller sur http://127.0.0.1:8000/karaoke
2. Enregistrer ou uploader un audio
3. Cliquer sur "Start Processing"
4. Les paroles apparaîtront progressivement (ligne par ligne style Spotify)
5. L'instrumental se prépare en arrière-plan
6. Activer le toggle "Background Instrumental" pour jouer l'instrumental pendant que vous chantez sur la piste vocale

