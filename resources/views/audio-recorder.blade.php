<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audio Recorder with AI Processing</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        h1 {
            color: #333;
            margin-bottom: 30px;
            text-align: center;
        }

        .recorder-section {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .upload-section {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        button {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            margin: 5px;
            transition: all 0.3s;
        }

        button:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        button:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .recording {
            background: #e74c3c;
        }

        .recording:hover {
            background: #c0392b;
        }

        #status {
            margin-top: 15px;
            padding: 15px;
            border-radius: 8px;
            background: white;
            font-size: 14px;
        }

        .controls {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: center;
            margin: 20px 0;
        }

        audio {
            width: 100%;
            margin: 15px 0;
            border-radius: 8px;
        }

        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }

        .file-input-wrapper input[type=file] {
            position: absolute;
            left: -9999px;
        }

        .file-input-label {
            background: #667eea;
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-block;
            transition: all 0.3s;
        }

        .file-input-label:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .result-section {
            background: #e8f5e9;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            display: none;
        }

        .result-section.show {
            display: block;
        }

        .lyrics-box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin: 15px 0;
            max-height: 300px;
            overflow-y: auto;
            white-space: pre-wrap;
            font-family: 'Courier New', monospace;
            border: 1px solid #ddd;
        }

        .loading {
            text-align: center;
            padding: 20px;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .error {
            background: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
        }

        .success {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
        }

        .download-links {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .download-links a {
            background: #4caf50;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }

        .download-links a:hover {
            background: #45a049;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(76, 175, 80, 0.4);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎵 Audio Recorder with AI Processing</h1>

        <!-- Recording Section -->
        <div class="recorder-section">
            <h2>📹 Record an audio</h2>
            <div class="controls">
                <button id="recordBtn">🔴 Start recording</button>
                <button id="stopBtn" disabled>⏹️ Stop</button>
                <button id="playBtn" disabled>▶️ Listen</button>
            </div>
            <audio id="audioPlayer" controls style="display: none;"></audio>
            <div id="status"></div>
        </div>

        <!-- Upload Section -->
        <div class="upload-section">
            <h2>📁 Or upload an audio file</h2>
            <div class="file-input-wrapper">
                <label for="audioFile" class="file-input-label">Choose a file</label>
                <input type="file" id="audioFile" accept="audio/*">
            </div>
            <span id="fileName" style="margin-left: 15px;"></span>
        </div>

        <div class="controls">
            <button id="processBtn" disabled>🚀 Process the audio (Transcription + Separation)</button>
        </div>

        <!-- Results Section -->
        <div class="result-section" id="resultSection">
            <h2>📊 Processing Results</h2>
            <div id="processingStatus"></div>
            <div id="lyricsSection" style="display: none;">
                <h3>📝 Transcribed Lyrics:</h3>
                <div class="lyrics-box" id="lyricsBox"></div>
            </div>
            <div id="downloadSection" style="display: none;">
                <h3>⬇️ Downloads:</h3>
                <div class="download-links" id="downloadLinks"></div>
            </div>
        </div>
    </div>

<script>
        // Configuration de l'API
        const API_URL = 'api/audio/recordings';
        
        // Ajouter le token CSRF à toutes les requêtes fetch
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        
// Intercept all fetch requests to add CSRF token
        const originalFetch = window.fetch;
        window.fetch = function(url, options = {}) {
            options.headers = {
                ...options.headers,
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            };
            return originalFetch(url, options);
        };
        
        let mediaRecorder;
        let audioChunks = [];
        let audioBlob;
        let currentRecordingId = null;

        const recordBtn = document.getElementById('recordBtn');
        const stopBtn = document.getElementById('stopBtn');
        const playBtn = document.getElementById('playBtn');
        const processBtn = document.getElementById('processBtn');
        const audioPlayer = document.getElementById('audioPlayer');
        const status = document.getElementById('status');
        const audioFileInput = document.getElementById('audioFile');
        const fileName = document.getElementById('fileName');
        const resultSection = document.getElementById('resultSection');
        const processingStatus = document.getElementById('processingStatus');
        const lyricsSection = document.getElementById('lyricsSection');
        const lyricsBox = document.getElementById('lyricsBox');
        const downloadSection = document.getElementById('downloadSection');
        const downloadLinks = document.getElementById('downloadLinks');

        // Démarrer l'enregistrement
        recordBtn.addEventListener('click', async () => {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                mediaRecorder = new MediaRecorder(stream);
                audioChunks = [];

                mediaRecorder.ondataavailable = (event) => {
                    audioChunks.push(event.data);
                };

                mediaRecorder.onstop = () => {
                    audioBlob = new Blob(audioChunks, { type: 'audio/wav' });
                    const audioUrl = URL.createObjectURL(audioBlob);
                    audioPlayer.src = audioUrl;
                    audioPlayer.style.display = 'block';
                    playBtn.disabled = false;
                    processBtn.disabled = false;
                    status.innerHTML = '✅ Recording finished';
                };

                mediaRecorder.start();
                recordBtn.disabled = true;
                recordBtn.classList.add('recording');
                stopBtn.disabled = false;
                status.innerHTML = '🔴 Recording in progress...';
            } catch (error) {
                status.innerHTML = `❌ Error: ${error.message}`;
            }
        });

        // Arrêter l'enregistrement
        stopBtn.addEventListener('click', () => {
            if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                mediaRecorder.stop();
                mediaRecorder.stream.getTracks().forEach(track => track.stop());
                recordBtn.disabled = false;
                recordBtn.classList.remove('recording');
                stopBtn.disabled = true;
            }
        });

        // Écouter l'enregistrement
        playBtn.addEventListener('click', () => {
            audioPlayer.play();
        });

        // Gérer l'upload de fichier
        audioFileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                fileName.textContent = file.name;
                audioBlob = file;
                processBtn.disabled = false;
                
                const audioUrl = URL.createObjectURL(file);
                audioPlayer.src = audioUrl;
                audioPlayer.style.display = 'block';
                playBtn.disabled = false;
            }
        });

// Traiter l'audio
        processBtn.addEventListener('click', async () => {
            if (!audioBlob) return;

            const formData = new FormData();
            
            // Déterminer le bon type MIME et extension
            let fileName = 'recording.wav';
            let mimeType = audioBlob.type;
            
            if (!mimeType || mimeType === 'audio/wav' || mimeType === '') {
                mimeType = 'audio/wav';
            } else if (mimeType.includes('mp3')) {
                fileName = 'recording.mp3';
            } else if (mimeType.includes('ogg')) {
                fileName = 'recording.ogg';
            } else if (mimeType.includes('webm')) {
                fileName = 'recording.webm';
                // Convertir webm en wav pour la compatibilité
                mimeType = 'audio/wav';
            }
            
            formData.append('audio', audioBlob, fileName);
            formData.append('title', 'My recording');

            processBtn.disabled = true;
            resultSection.classList.add('show');
            processingStatus.innerHTML = '<div class="loading"><div class="spinner"></div><p>Upload in progress...</p></div>';

            try {
                const response = await fetch(API_URL, {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.error || data.message || 'Error during upload');
                }

                currentRecordingId = data.recording.id;
                processingStatus.innerHTML = '<div class="success">✅ File uploaded successfully! Processing in progress...</div>';
                
                // Vérifier le statut toutes les 5 secondes
                checkStatus();
            } catch (error) {
                processingStatus.innerHTML = `<div class="error">❌ Error: ${error.message}</div>`;
                processBtn.disabled = false;
            }
        });

        // Vérifier le statut du traitement
        async function checkStatus() {
            if (!currentRecordingId) return;

            try {
                const response = await fetch(`${API_URL}/${currentRecordingId}/status`);
                const data = await response.json();

                if (data.status === 'completed') {
                    processingStatus.innerHTML = '<div class="success">🎉 Processing completed!</div>';
                    
                    // Afficher les paroles
                    if (data.has_lyrics) {
                        const recordingResponse = await fetch(`${API_URL}/${currentRecordingId}`);
                        const recording = await recordingResponse.json();
                        lyricsBox.textContent = recording.lyrics;
                        lyricsSection.style.display = 'block';
                    }

                    // Afficher les liens de téléchargement
                    if (data.has_vocals && data.has_instrumental) {
                        downloadLinks.innerHTML = `
                            <a href="${API_URL}/${currentRecordingId}/download/original" download>📥 Original</a>
                            <a href="${API_URL}/${currentRecordingId}/download/vocals" download>🎤 Vocals</a>
                            <a href="${API_URL}/${currentRecordingId}/download/instrumental" download>🎸 Instrumental</a>
                        `;
                        downloadSection.style.display = 'block';
                    }

                    processBtn.disabled = false;
                } else if (data.status === 'failed') {
                    processingStatus.innerHTML = `<div class="error">❌ Processing failed: ${data.error}</div>`;
                    processBtn.disabled = false;
                } else {
                    // Continuer à vérifier
                    const statusText = {
                        'uploaded': '⏳ File uploaded, waiting...',
                        'transcribing': '📝 Transcribing lyrics in progress...',
                        'separating': '🎵 Audio separation in progress...'
                    };
                    processingStatus.innerHTML = `<div class="loading"><div class="spinner"></div><p>${statusText[data.status] || 'Processing...'}</p></div>`;
                    setTimeout(checkStatus, 5000);
                }
            } catch (error) {
                processingStatus.innerHTML = `<div class="error">❌ Error: ${error.message}</div>`;
                processBtn.disabled = false;
            }
        }
    </script>
</body>
</html>