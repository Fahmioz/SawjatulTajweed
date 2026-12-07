@extends('layouts.student')

@section('title', 'Submit Assignment')
@section('user-role', 'Student • Submit Work')

@section('navigation')
    @include('partials.student-nav')
@endsection

@section('content')
<div class="container-grid">
    <!-- LEFT COLUMN - Assignment Info -->
    <div class="assignment-info-column">
        <div class="assignment-header-card">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                <h1 style="margin: 0; flex: 1;">{{ $assignment->surah ? $assignment->surah . ' ' . $assignment->start_verse . '-' . ($assignment->end_verse ?? $assignment->start_verse) : 'Assignment' }}</h1>
                <a href="{{ url()->previous() }}" class="back-link">
                    <i class="fas fa-arrow-left"></i>
                    Back to Classroom
                </a>
            </div>
            
            <div class="assignment-meta">
                <div class="meta-item-highlight">
                    <i class="fas fa-calendar"></i>
                    Due: {{ \Carbon\Carbon::parse($assignment->due_date)->format('M d, Y g:i A') }}
                </div>
                <div class="meta-item-highlight">
                    <i class="fas fa-star"></i>
                    {{ $assignment->total_marks }} Points
                </div>
            </div>
        </div>
        
        @if($assignment->instructions)
        <div class="info-card">
            <div class="info-card-title">
                <i class="fas fa-info-circle"></i>
                Instructions
            </div>
            <div class="instructions-box">
                {{ $assignment->instructions }}
            </div>
        </div>
        @endif
        
        @if($verses)
        @php
            $verseDisplay = is_array($verses) ? $verses : ['arabic_html' => (string) $verses, 'arabic_plain' => (string) $verses, 'translation' => ''];
        @endphp
        <div class="info-card">
            <div class="info-card-title">
                <i class="fas fa-book-quran"></i>
                Verses to Recite
            </div>
            <div class="verses-display">
                @if(!empty($verseDisplay['arabic_html']))
                    {!! $verseDisplay['arabic_html'] !!}
                @else
                    {!! nl2br(e($verseDisplay['arabic_plain'] ?? '')) !!}
                @endif
            </div>
            @if(!empty($verseDisplay['translation']))
            <div style="margin-top: 12px; color: #000000; font-size: 0.95rem; line-height: 1.7; white-space: pre-wrap;">
                {!! nl2br(e($verseDisplay['translation'])) !!}
            </div>
            @endif
        </div>
        @endif
        
        @if($assignment->tajweed_rules)
        <div class="tajweed-rules-card">
            <div class="info-card-title">
                <i class="fas fa-star"></i>
                Focus on These Tajweed Rules
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px;">
                @foreach((array)$assignment->tajweed_rules as $rule)
                    <span class="rule-badge">{{ $rule }}</span>
                @endforeach
            </div>
        </div>
        @endif

        @if($assignment->material)
        <div class="info-card" style="border-left: 4px solid #d4af37;">
            <div class="info-card-title">
                <i class="fas fa-book-open" style="color:#d4af37;"></i>
                Reference Material
            </div>
            <p style="color:#555; margin-bottom:14px; font-size:0.95rem;">
                Review this material before submitting your assignment.
            </p>

            {{-- Show individual items (PDFs, YouTube, URLs) if available --}}
            @if($assignment->material->items && $assignment->material->items->count() > 0)
                <div style="display:flex; flex-direction:column; gap:10px; margin-bottom:14px;">
                    @foreach($assignment->material->items as $item)
                        @if($item->type === 'youtube' && $item->path)
                            @php
                                preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $item->path, $ytMatch);
                                $videoId = $ytMatch[1] ?? null;
                            @endphp
                            @if($videoId)
                            <div style="border-radius:10px; overflow:hidden; border:2px solid #1abc9c;">
                                @if($item->title)
                                    <div style="padding:8px 12px; background:#f8f9fa; font-weight:600; font-size:0.9rem; color:#0a5c36;">
                                        <i class="fab fa-youtube" style="color:#e74c3c;"></i> {{ $item->title }}
                                    </div>
                                @endif
                                <iframe width="100%" height="200"
                                    src="https://www.youtube.com/embed/{{ $videoId }}"
                                    frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                    allowfullscreen style="display:block;"></iframe>
                            </div>
                            @endif
                        @elseif(in_array($item->type, ['file','image']) && $item->path)
                            <a href="{{ asset('storage/' . $item->path) }}" target="_blank"
                               style="display:flex; align-items:center; gap:10px; padding:12px 16px; background:#f0faf5; border:2px solid #1abc9c; border-radius:10px; text-decoration:none; color:#0a5c36; font-weight:600; font-size:0.9rem; transition:background 0.2s;"
                               onmouseover="this.style.background='#d4f5e9'" onmouseout="this.style.background='#f0faf5'">
                                <i class="fas fa-file-pdf" style="color:#e74c3c; font-size:1.3rem;"></i>
                                {{ $item->title ?: basename($item->path) }}
                                <i class="fas fa-external-link-alt" style="margin-left:auto; font-size:0.8rem;"></i>
                            </a>
                        @elseif($item->type === 'url' && $item->path)
                            <a href="{{ $item->path }}" target="_blank"
                               style="display:flex; align-items:center; gap:10px; padding:12px 16px; background:#f0faf5; border:2px solid #1abc9c; border-radius:10px; text-decoration:none; color:#0a5c36; font-weight:600; font-size:0.9rem; transition:background 0.2s;"
                               onmouseover="this.style.background='#d4f5e9'" onmouseout="this.style.background='#f0faf5'">
                                <i class="fas fa-link" style="color:#1abc9c; font-size:1.2rem;"></i>
                                {{ $item->title ?: $item->path }}
                                <i class="fas fa-external-link-alt" style="margin-left:auto; font-size:0.8rem;"></i>
                            </a>
                        @endif
                    @endforeach
                </div>
            @endif

            <a href="{{ route('student.material.show', ['id' => $assignment->material->material_id, 'from' => 'assignment', 'assignment' => $assignment->assignment_id]) }}"
               style="display:inline-flex; align-items:center; gap:8px; padding:10px 20px; background:linear-gradient(135deg,#d4af37,#f1c40f); color:#0a5c36; border:2px solid #b38f2d; border-radius:10px; font-weight:700; font-size:0.95rem; text-decoration:none; transition:all 0.2s;"
               onmouseover="this.style.opacity='0.85'" onmouseout="this.style.opacity='1'">
                <i class="fas fa-book"></i>
                View Full Material: {{ $assignment->material->title }}
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        @endif
    </div>
    
    <!-- RIGHT COLUMN - Submission Form -->
    <div class="submission-column">
        <div class="submission-card">
            <div class="submission-card-title">
                <i class="fas fa-microphone"></i>
                Submit Your Work
            </div>
            
            <form id="submissionForm" action="{{ route('student.assignment.store', $assignment->assignment_id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                
                @if($assignment->is_voice_submission)
                <!-- Submission Method Choice -->
                <div style="margin-bottom: 25px;">
                    <label style="display: block; color: #0a5c36; font-weight: 700; margin-bottom: 15px; font-size: 1.05rem;">
                        Choose Submission Method
                    </label>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <label style="display: flex; align-items: center; gap: 10px; padding: 15px; background: white; border: 2px solid #1abc9c; border-radius: 10px; cursor: pointer; transition: all 0.3s ease;" onclick="showRecordingInterface()">
                            <input type="radio" name="submission_method" value="record" checked style="width: 18px; height: 18px; cursor: pointer; accent-color: #1abc9c;">
                            <div>
                                <div style="color: #0a5c36; font-weight: 700; font-size: 1rem;">🎤 Record Now</div>
                                <div style="color: #666; font-size: 0.85rem;">Record your recitation directly in the browser</div>
                            </div>
                        </label>
                        
                        <label style="display: flex; align-items: center; gap: 10px; padding: 15px; background: white; border: 2px solid #1abc9c; border-radius: 10px; cursor: pointer; transition: all 0.3s ease;" onclick="showUploadInterface()">
                            <input type="radio" name="submission_method" value="upload" style="width: 18px; height: 18px; cursor: pointer; accent-color: #1abc9c;">
                            <div>
                                <div style="color: #0a5c36; font-weight: 700; font-size: 1rem;">📤 Upload File</div>
                                <div style="color: #666; font-size: 0.85rem;">Upload a pre-recorded audio file</div>
                            </div>
                        </label>
                    </div>
                </div>
                
                <!-- Recording Interface -->
                <div class="recording-interface" id="recordingInterface">
                    <div class="recording-status">
                        <div class="status-text" id="recordingStatus">Ready to record</div>
                        <div class="recording-timer" id="recordingTimer">00:00</div>
                    </div>
                    
                    <div class="control-buttons">
                        <button type="button" class="btn-record" id="startRecordBtn" onclick="startRecording()">
                            <i class="fas fa-circle"></i> Start Recording
                        </button>
                        <button type="button" class="btn-stop" id="stopRecordBtn" onclick="stopRecording()" disabled>
                            <i class="fas fa-stop"></i> Stop
                        </button>
                    </div>
                    
                    <div id="audioPlayback" class="audio-playback" style="display: none;">
                        <div class="playback-title">🎵 Preview Your Recording</div>
                        <audio id="audioPlayer" class="audio-player" controls></audio>
                        <button type="button" class="btn-delete" onclick="deleteRecording()">
                            <i class="fas fa-trash"></i> Delete & Re-record
                        </button>
                    </div>
                    
                    <input type="hidden" name="recorded_audio" id="recordedAudio">
                    <input type="hidden" name="transcription" id="transcriptionInput">
                </div>
                
                <!-- Upload Interface -->
                <div class="upload-interface" id="uploadInterface" style="display: none;">
                    <div style="font-size: 2.5rem; margin-bottom: 12px;">📤</div>
                    <input type="file" name="audio_file" id="audioFileInput" class="file-input" accept="audio/*,video/webm,video/mp4" onchange="showFileName(this)">
                    <div class="upload-info">
                        Supported: MP3, WAV, M4A, WEBM, MP4<br>
                        Maximum size: 10MB
                    </div>
                    <div id="selectedFileName" class="selected-file"></div>
                </div>
                @else
                <!-- Text Submission -->
                <div style="margin-bottom: 20px;">
                    <label style="display: block; color: #0a5c36; font-weight: 700; margin-bottom: 10px;">
                        Your Response
                    </label>
                    <textarea name="text_submission" rows="8" style="width: 100%; padding: 12px; border: 2px solid #1abc9c; border-radius: 8px; font-family: inherit; font-size: 1rem;" required>{{ old('text_submission') }}</textarea>
                </div>
                @endif
                
                <div class="form-actions">
                    <button type="submit" class="btn-submit" id="submitBtn">
                        <i class="fas fa-paper-plane"></i> Submit Assignment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Submitting Overlay -->
<div id="submittingOverlay" class="submitting-overlay">
    <div class="submitting-content">
        <div class="spinner"></div>
        <h3 style="color: #0a5c36; margin-bottom: 10px;">Processing Your Submission...</h3>
        <p style="color: #666;">Analyzing your recitation with AI<br>This may take 15-30 seconds</p>
    </div>
</div>

<script>
    let mediaRecorder;
    let audioChunks = [];
    let audioBlob;
    let audioStream;
    let recordingInterval;
    let recordingSeconds = 0;

    async function startRecording() {
        try {
            audioStream = await navigator.mediaDevices.getUserMedia({ audio: true });
            mediaRecorder = new MediaRecorder(audioStream);
            audioChunks = [];
            
            mediaRecorder.ondataavailable = (event) => {
                if (event.data.size > 0) {
                    audioChunks.push(event.data);
                }
            };

            mediaRecorder.onstop = () => {
                audioBlob = new Blob(audioChunks, { type: 'audio/webm;codecs=opus' });
                const audioUrl = URL.createObjectURL(audioBlob);
                
                document.getElementById('audioPlayer').src = audioUrl;
                document.getElementById('audioPlayback').style.display = 'block';
                
                const reader = new FileReader();
                reader.readAsDataURL(audioBlob);
                reader.onloadend = () => {
                    document.getElementById('recordedAudio').value = reader.result;
                };
            };

            mediaRecorder.start(1000);
            
            document.getElementById('startRecordBtn').disabled = true;
            document.getElementById('stopRecordBtn').disabled = false;
            document.getElementById('recordingStatus').textContent = '🔴 Recording in progress...';
            document.getElementById('recordingStatus').style.color = '#e74c3c';
            
            recordingInterval = setInterval(() => {
                recordingSeconds++;
                const minutes = Math.floor(recordingSeconds / 60).toString().padStart(2, '0');
                const seconds = (recordingSeconds % 60).toString().padStart(2, '0');
                document.getElementById('recordingTimer').textContent = `${minutes}:${seconds}`;
            }, 1000);
            
        } catch (error) {
            console.error('Recording error:', error);
            alert('🎤 Microphone access denied. Please allow microphone access and try again.');
        }
    }

    function stopRecording() {
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
            mediaRecorder.stop();
        }
        
        if (audioStream) {
            audioStream.getTracks().forEach(track => track.stop());
            audioStream = null;
        }
        
        if (recordingInterval) {
            clearInterval(recordingInterval);
        }
        
        document.getElementById('startRecordBtn').disabled = false;
        document.getElementById('stopRecordBtn').disabled = true;
        document.getElementById('recordingStatus').textContent = '✅ Recording completed';
        document.getElementById('recordingStatus').style.color = '#4caf50';
    }

    function deleteRecording() {
        if (audioStream) {
            audioStream.getTracks().forEach(track => track.stop());
            audioStream = null;
        }
        
        audioBlob = null;
        audioChunks = [];
        recordingSeconds = 0;
        
        document.getElementById('recordingTimer').textContent = '00:00';
        document.getElementById('audioPlayback').style.display = 'none';
        document.getElementById('audioPlayer').src = '';
        document.getElementById('recordedAudio').value = '';
        document.getElementById('recordingStatus').textContent = 'Ready to record';
        document.getElementById('recordingStatus').style.color = '#0a5c36';
        
        if (recordingInterval) {
            clearInterval(recordingInterval);
        }
    }

    function showFileName(input) {
        const fileName = input.files[0]?.name || '';
        if (fileName) {
            const fileSize = (input.files[0].size / 1024 / 1024).toFixed(2);
            document.getElementById('selectedFileName').textContent = '✓ Selected: ' + fileName + ' (' + fileSize + ' MB)';
        }
    }

    function showRecordingInterface() {
        document.getElementById('recordingInterface').style.display = 'block';
        document.getElementById('uploadInterface').style.display = 'none';
        document.getElementById('audioFileInput').value = '';
        document.getElementById('selectedFileName').textContent = '';
    }

    function showUploadInterface() {
        document.getElementById('recordingInterface').style.display = 'none';
        document.getElementById('uploadInterface').style.display = 'block';
        deleteRecording();
    }

    document.getElementById('submissionForm')?.addEventListener('submit', function(e) {
        @if($assignment->is_voice_submission)
        const submissionMethod = document.querySelector('input[name="submission_method"]:checked')?.value;
        const recordedAudio = document.getElementById('recordedAudio')?.value;
        const uploadedFile = document.getElementById('audioFileInput')?.files?.length > 0;
        
        if (submissionMethod === 'record' && !recordedAudio) {
            e.preventDefault();
            alert('⚠️ Please record your audio before submitting.');
            return false;
        }
        
        if (submissionMethod === 'upload' && !uploadedFile) {
            e.preventDefault();
            alert('⚠️ Please either record your recitation or upload an audio file before submitting.');
            return false;
        }
        @endif
        
        document.getElementById('submittingOverlay').style.display = 'flex';
        
        const submitBtn = document.getElementById('submitBtn');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.6';
            submitBtn.style.cursor = 'not-allowed';
        }
    });
</script>
@endsection
