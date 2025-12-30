<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Karaoké avec Paroles Synchronisées</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            color: white;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        h1 {
            text-align: center;
            margin-bottom: 30px;
            font-size: 2rem;
            background: linear-gradient(90deg, #e94560, #ff6b6b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Recording Section */
        .recorder-section {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 25px;
            border-radius: 20px;
            margin-bottom: 25px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .controls {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            justify-content: center;
            margin: 20px 0;
        }

        button {
            background: linear-gradient(135deg, #e94560, #ff6b6b);
            color: white;
            border: none;
            padding: 12px 28px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(233, 69, 96, 0.3);
        }

        button:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(233, 69, 96, 0.4);
        }

        button:disabled {
            background: #444;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        button.record-btn {
            background: linear-gradient(135deg, #e94560, #ff6b6b);
        }

        button.stop-btn {
            background: linear-gradient(135deg, #ff4757, #ff6b81);
        }

        button.play-btn {
            background: linear-gradient(135deg, #2ed573, #7bed9f);
        }

        /* File Upload */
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
            background: linear-gradient(135deg, #5352ed, #70a1ff);
            color: white;
            padding: 12px 28px;
            border-radius: 50px;
            cursor: pointer;
            display: inline-block;
            font-weight: 600;
            transition: all 0.3s;
        }

        .file-input-label:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(83, 82, 237, 0.4);
        }

        audio {
            width: 100%;
            margin: 15px 0;
            border-radius: 10px;
        }

        /* Audio Players */
        .players-container {
            display: none;
        }

        .players-container.active {
            display: block;
        }

        .main-audio-section {
            background: rgba(255, 255, 255, 0.05);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
        }

        /* Karaoke Lyrics Display */
        .karaoke-section {
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 40px 30px;
            margin-bottom: 25px;
            min-height: 300px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .lyrics-container {
            position: relative;
            height: 200px;
            overflow: hidden;
        }

        .lyrics-scroll {
            position: absolute;
            width: 100%;
            transition: transform 0.5s ease;
        }

        .lyric-line {
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 10px;
            font-size: 18px;
            text-align: center;
            transition: all 0.3s ease;
            opacity: 0.4;
            cursor: pointer;
        }

        .lyric-line:hover {
            opacity: 0.7;
            background: rgba(255, 255, 255, 0.1);
        }

        .lyric-line.current {
            opacity: 1;
            font-size: 24px;
            font-weight: 700;
            background: linear-gradient(135deg, rgba(233, 69, 96, 0.3), rgba(255, 107, 107, 0.3));
            transform: scale(1.05);
            box-shadow: 0 4px 20px rgba(233, 69, 96, 0.3);
        }

        .lyric-line.upcoming {
            opacity: 0.6;
        }

        /* Timeline */
        .timeline-container {
            margin: 25px 0;
        }

        .timeline {
            width: 100%;
            height: 8px;
            -webkit-appearance: none;
            appearance: none;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 4px;
            outline: none;
            cursor: pointer;
        }

        .timeline::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 18px;
            height: 18px;
            background: linear-gradient(135deg, #e94560, #ff6b6b);
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 2px 10px rgba(233, 69, 96, 0.5);
        }

        .timeline-info {
            display: flex;
            justify-content: space-between;
            margin-top: 8px;
            font-size: 13px;
            opacity: 0.8;
        }

        /* Instrumental Toggle */
        .instrumental-section {
            background: rgba(46, 213, 115, 0.1);
            border: 1px solid rgba(46, 213, 115, 0.3);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            display: none;
        }

        .instrumental-section.active {
            display: block;
        }

        .instrumental-toggle {
            display: flex;
            align-items: center;
            gap: 15px;
            cursor: pointer;
        }

        .toggle-switch {
            position: relative;
            width: 60px;
            height: 30px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            transition: all 0.3s;
        }

        .toggle-switch.active {
            background: linear-gradient(135deg, #2ed573, #7bed9f);
        }

        .toggle-switch::after {
            content: '';
            position: absolute;
            width: 24px;
            height: 24px;
            background: white;
            border-radius: 50%;
            top: 3px;
            left: 3px;
            transition: all 0.3s;
        }

        .toggle-switch.active::after {
            left: 33px;
        }

        /* Processing Status */
        .processing-status {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: none;
        }

        .processing-status.active {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .spinner {
            width: 24px;
            height: 24px;
            border: 3px solid rgba(255, 193, 7, 0.3);
            border-top-color: #ffc107;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Notification */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, #2ed573, #7bed9f);
            color: white;
            padding: 15px 25px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(46, 213, 115, 0.4);
            transform: translateX(150%);
            transition: transform 0.5s ease;
            z-index: 1000;
        }

        .notification.show {
            transform: translateX(0);
        }

        /* Uploaded Recordings List */
        .recordings-list {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            padding: 20px;
            margin-top: 25px;
        }

        .recording-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            cursor: pointer;
            transition: all 0.3s;
        }

        .recording-item:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .recording-item:last-child {
            border-bottom: none;
        }

        .recording-title {
            font-weight: 500;
        }

        .recording-status {
            font-size: 12px;
            padding: 5px 12px;
            border-radius: 20px;
        }

        .status-uploading {
            background: rgba(33, 150, 243, 0.2);
            color: #2196f3;
        }

        .status-transcribing {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
        }

        .status-separating {
            background: rgba(156, 39, 176, 0.2);
            color: #9c27b0;
        }

        .status-completed {
            background: rgba(46, 213, 115, 0.2);
            color: #2ed573;
        }

        .status-failed {
            background: rgba(244, 67, 54, 0.2);
            color: #f44336;
        }

        /* Lyrics placeholder */
        .lyrics-placeholder {
            text-align: center;
            opacity: 0.5;
            padding: 40px;
        }

        .lyrics-placeholder svg {
            width: 60px;
            height: 60px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎤 Karaoké Intelligent</h1>

        <!-- Recording Section -->
        <div class="recorder-section">
            <div class="controls">
                <button class="record-btn" id="recordBtn">🔴 Record</button>
                <button class="stop-btn" id="stopBtn" disabled>⏹️ Stop</button>
                <button class="play-btn" id="playBtn" disabled>▶️ Listen</button>
            </div>
            
            <div class="controls">
                <div class="file-input-wrapper">
                    <label for="audioFile" class="file-input-label">📁 Upload Audio</label>
                    <input type="file" id="audioFile" accept="audio/*">
                </div>
                <button id="processBtn" disabled>🚀 Start Processing</button>
            </div>

            <audio id="mainAudio" controls></audio>
        </div>

        <!-- Processing Status -->
        <div class="processing-status" id="processingStatus">
            <div class="spinner"></div>
            <span id="statusText">Processing audio...</span>
        </div>

        <!-- Instrumental Section -->
        <div class="instrumental-section" id="instrumentalSection">
            <div class="instrumental-toggle" id="instrumentalToggle">
                <div class="toggle-switch" id="toggleSwitch"></div>
                <span>🎵 Background Instrumental</span>
            </div>
            <audio id="instrumentalAudio" style="display: none;"></audio>
        </div>

        <!-- Karaoke Section -->
        <div class="karaoke-section" id="karaokeSection" style="display: none;">
            <div class="lyrics-container">
                <div class="lyrics-scroll" id="lyricsScroll">
                    <div class="lyrics-placeholder">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z"/>
                        </svg>
                        <p>Paroles en cours de génération...</p>
                    </div>
                </div>
            </div>

            <div class="timeline-container">
                <input type="range" class="timeline" id="timeline" min="0" max="100" value="0">
                <div class="timeline-info">
                    <span id="currentTime">0:00</span>
                    <span id="totalTime">0:00</span>
                </div>
            </div>
        </div>

        <!-- Recordings List -->
        <div class="recordings-list">
            <h3 style="margin-bottom: 15px;">📚 My Recordings</h3>
            <div id="recordingsList">
                <div class="lyrics-placeholder">
                    <p>No recordings yet</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Notification -->
    <div class="notification" id="notification">
        🎉 Instrumental ready!
    </div>

<script>
        // API Configuration
        const API_URL = 'api/audio/recordings';
        
        // CSRF Token
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        
        // Override fetch to include CSRF token
        const originalFetch = window.fetch;
        window.fetch = function(url, options = {}) {
            options.headers = {
                ...options.headers,
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            };
            return originalFetch(url, options);
        };

        // State
        let mediaRecorder;
        let audioChunks = [];
        let audioBlob;
        let currentRecordingId = null;
        let lyricsData = null;
        let instrumentalReady = false;
        let instrumentalEnabled = false;
        let animationFrame = null;

        // DOM Elements
        const recordBtn = document.getElementById('recordBtn');
        const stopBtn = document.getElementById('stopBtn');
        const playBtn = document.getElementById('playBtn');
        const processBtn = document.getElementById('processBtn');
        const audioFileInput = document.getElementById('audioFile');
        const mainAudio = document.getElementById('mainAudio');
        const instrumentalAudio = document.getElementById('instrumentalAudio');
        const instrumentalSection = document.getElementById('instrumentalSection');
        const instrumentalToggle = document.getElementById('instrumentalToggle');
        const toggleSwitch = document.getElementById('toggleSwitch');
        const karaokeSection = document.getElementById('karaokeSection');
        const lyricsScroll = document.getElementById('lyricsScroll');
        const timeline = document.getElementById('timeline');
        const currentTimeEl = document.getElementById('currentTime');
        const totalTimeEl = document.getElementById('totalTime');
        const processingStatus = document.getElementById('processingStatus');
        const statusText = document.getElementById('statusText');
        const recordingsList = document.getElementById('recordingsList');
        const notification = document.getElementById('notification');

        // Recording Functions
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
                    mainAudio.src = audioUrl;
                    playBtn.disabled = false;
                    processBtn.disabled = false;
                    recordBtn.textContent = '🔴 Record';
                };

                mediaRecorder.start();
                recordBtn.textContent = '🔴 Recording...';
                stopBtn.disabled = false;
            } catch (error) {
                alert('Error accessing microphone: ' + error.message);
            }
        });

        stopBtn.addEventListener('click', () => {
            if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                mediaRecorder.stop();
                mediaRecorder.stream.getTracks().forEach(track => track.stop());
                stopBtn.disabled = true;
            }
        });

        playBtn.addEventListener('click', () => {
            mainAudio.play();
        });

        // File Upload
        audioFileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                audioBlob = file;
                processBtn.disabled = false;
                
                const audioUrl = URL.createObjectURL(file);
                mainAudio.src = audioUrl;
                playBtn.disabled = false;
            }
        });

        // Process Audio
        processBtn.addEventListener('click', async () => {
            if (!audioBlob) return;

            const formData = new FormData();
            let fileName = 'recording.wav';
            if (audioBlob.type && audioBlob.type.includes('mp3')) {
                fileName = 'recording.mp3';
            }
            formData.append('audio', audioBlob, fileName);
            formData.append('title', 'Recording ' + new Date().toLocaleString());

            processBtn.disabled = true;
            processingStatus.classList.add('active');
            statusText.textContent = 'Uploading and starting transcription...';

            try {
                const response = await fetch(API_URL, {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.error || 'Upload failed');
                }

                currentRecordingId = data.recording.id;
                statusText.textContent = 'Transcription in progress...';
                
                // Start monitoring
                checkStatus();
                loadRecordingsList();

            } catch (error) {
                statusText.textContent = 'Error: ' + error.message;
                processBtn.disabled = false;
            }
        });

        // Check Processing Status
        async function checkStatus() {
            if (!currentRecordingId) return;

            try {
                const response = await fetch(`${API_URL}/${currentRecordingId}/status`);
                const data = await response.json();

                // Update status text
                const statusMessages = {
                    'uploaded': 'File uploaded, starting...',
                    'transcribing': '📝 Transcribing lyrics...',
                    'separating': '🎵 Separating audio tracks...',
                    'transcribed_only': 'Transcription complete, separation in progress...',
                    'completed': 'Processing complete!',
                    'failed': 'Processing failed'
                };
                statusText.textContent = statusMessages[data.status] || 'Processing...';

                // Check for lyrics
                if (data.has_lyrics_sync && !lyricsData) {
                    await loadLyrics();
                }

                // Check for instrumental
                if (data.has_instrumental && !instrumentalReady) {
                    instrumentalReady = true;
                    instrumentalSection.classList.add('active');
                    instrumentalAudio.src = `${API_URL}/${currentRecordingId}/download/instrumental`;
                    showNotification('🎉 Instrumental ready! You can enable background music.');
                }

                // Continue checking if not complete
                if (data.status !== 'completed' && data.status !== 'failed') {
                    setTimeout(checkStatus, 3000);
                } else {
                    processBtn.disabled = false;
                    if (data.status === 'completed') {
                        setTimeout(() => {
                            processingStatus.classList.remove('active');
                        }, 2000);
                    }
                }

            } catch (error) {
                console.error('Status check error:', error);
                setTimeout(checkStatus, 5000);
            }
        }

        // Load Lyrics with Timestamps
        async function loadLyrics() {
            try {
                const response = await fetch(`${API_URL}/${currentRecordingId}/lyrics-sync`);
                const data = await response.json();

                if (data.lyrics_with_timestamps && data.lyrics_with_timestamps.length > 0) {
                    lyricsData = data;
                    renderLyrics(data.lyrics_with_timestamps);
                    karaokeSection.style.display = 'block';
                    
                    // Update total time
                    const duration = data.duration || mainAudio.duration;
                    totalTimeEl.textContent = formatTime(duration);
                    timeline.max = Math.ceil(duration);
                }
            } catch (error) {
                console.error('Error loading lyrics:', error);
            }
        }

        // Render Lyrics
        function renderLyrics(lines) {
            lyricsScroll.innerHTML = '';
            
            lines.forEach((line, index) => {
                const lineEl = document.createElement('div');
                lineEl.className = 'lyric-line';
                lineEl.textContent = line.text;
                lineEl.dataset.index = index;
                lineEl.dataset.start = line.start;
                lineEl.dataset.end = line.end;
                
                // Click to seek
                lineEl.addEventListener('click', () => {
                    mainAudio.currentTime = line.start;
                });
                
                lyricsScroll.appendChild(lineEl);
            });
        }

        // Update Lyrics Display
        function updateLyricsDisplay() {
            const currentTime = mainAudio.currentTime;
            const lines = document.querySelectorAll('.lyric-line');
            
            let activeLine = null;
            
            lines.forEach((line) => {
                const start = parseFloat(line.dataset.start);
                const end = parseFloat(line.dataset.end);
                
                line.classList.remove('current', 'upcoming');
                
                if (currentTime >= start && currentTime < end) {
                    line.classList.add('current');
                    activeLine = line;
                } else if (currentTime < start) {
                    line.classList.add('upcoming');
                }
            });

            // Scroll to current line
            if (activeLine) {
                const containerHeight = 200;
                const lineHeight = 60;
                const lineIndex = parseInt(activeLine.dataset.index);
                const offset = (lineIndex * lineHeight) - (containerHeight / 2) + (lineHeight / 2);
                lyricsScroll.style.transform = `translateY(-${offset}px)`;
            }

            // Update timeline
            timeline.value = currentTime;
            currentTimeEl.textContent = formatTime(currentTime);

            animationFrame = requestAnimationFrame(updateLyricsDisplay);
        }

        // Timeline Interaction
        timeline.addEventListener('input', () => {
            mainAudio.currentTime = timeline.value;
        });

        mainAudio.addEventListener('play', () => {
            cancelAnimationFrame(animationFrame);
            animationFrame = requestAnimationFrame(updateLyricsDisplay);
            
            // Start instrumental if enabled
            if (instrumentalEnabled && instrumentalReady) {
                instrumentalAudio.play();
            }
        });

        mainAudio.addEventListener('pause', () => {
            cancelAnimationFrame(animationFrame);
            instrumentalAudio.pause();
        });

        mainAudio.addEventListener('ended', () => {
            cancelAnimationFrame(animationFrame);
            instrumentalAudio.pause();
            instrumentalAudio.currentTime = 0;
        });

        // Instrumental Toggle
        instrumentalToggle.addEventListener('click', () => {
            instrumentalEnabled = !instrumentalEnabled;
            toggleSwitch.classList.toggle('active', instrumentalEnabled);
            
            if (instrumentalEnabled && instrumentalReady && mainAudio.paused) {
                instrumentalAudio.play();
            } else if (!instrumentalEnabled) {
                instrumentalAudio.pause();
            }
        });

        // Synchronize instrumental with main audio
        mainAudio.addEventListener('timeupdate', () => {
            if (Math.abs(instrumentalAudio.currentTime - mainAudio.currentTime) > 0.5) {
                instrumentalAudio.currentTime = mainAudio.currentTime;
            }
        });

        // Show Notification
        function showNotification(message) {
            notification.textContent = message;
            notification.classList.add('show');
            setTimeout(() => {
                notification.classList.remove('show');
            }, 5000);
        }

        // Format Time
        function formatTime(seconds) {
            if (isNaN(seconds)) return '0:00';
            const mins = Math.floor(seconds / 60);
            const secs = Math.floor(seconds % 60);
            return `${mins}:${secs.toString().padStart(2, '0')}`;
        }

        // Load Recordings List
        async function loadRecordingsList() {
            try {
                const response = await fetch(API_URL);
                const recordings = await response.json();

                if (recordings.length === 0) {
                    recordingsList.innerHTML = '<div class="lyrics-placeholder"><p>No recordings yet</p></div>';
                    return;
                }

                recordingsList.innerHTML = recordings.reverse().map(rec => `
                    <div class="recording-item" onclick="loadRecording(${rec.id})">
                        <span class="recording-title">${rec.title}</span>
                        <span class="recording-status status-${rec.status}">${rec.status}</span>
                    </div>
                `).join('');

            } catch (error) {
                console.error('Error loading recordings:', error);
            }
        }

        // Load Recording
        async function loadRecording(id) {
            currentRecordingId = id;
            
            try {
                const response = await fetch(`${API_URL}/${id}`);
                const recording = await response.json();

                // Set audio source
                mainAudio.src = `${API_URL}/${id}/download/original`;
                
                // Update timeline max
                totalTimeEl.textContent = formatTime(recording.duration || 0);
                timeline.max = Math.ceil(recording.duration || 0);

                // Load lyrics if available
                if (recording.lyrics_with_timestamps) {
                    lyricsData = { lyrics_with_timestamps: recording.lyrics_with_timestamps };
                    renderLyrics(recording.lyrics_with_timestamps);
                    karaokeSection.style.display = 'block';
                } else {
                    karaokeSection.style.display = 'none';
                }

                // Check instrumental
                if (recording.instrumental_file_path) {
                    instrumentalReady = true;
                    instrumentalSection.classList.add('active');
                    instrumentalAudio.src = `${API_URL}/${id}/download/instrumental`;
                } else {
                    instrumentalReady = false;
                    instrumentalSection.classList.remove('active');
                }

                processBtn.disabled = false;

            } catch (error) {
                console.error('Error loading recording:', error);
            }
        }

        // Global function to load recording
        window.loadRecording = loadRecording;

        // Initialize
        loadRecordingsList();
    </script>
</body>
</html>

