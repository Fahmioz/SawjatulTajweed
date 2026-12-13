/* Assignment recording and submission controls. */
(function () {
    'use strict';

    var CONFIG = window.ASSIGNMENT_SUBMIT_CONFIG || {};
    var IS_VOICE = !!CONFIG.isVoice;
    var HAS_CURRENT_AUDIO = !!CONFIG.hasCurrentAudio;
    var DEFAULT_SUBMIT_LABEL = CONFIG.defaultSubmitLabel || 'Submit Assignment';
    var mediaRecorder = null;
    var audioChunks = [];
    var audioBlob = null;
    var audioStream = null;
    var recordingInterval = null;
    var recordingSeconds = 0;
    var analysisPromise = null;
    var lastReport = null;
    var autoOpenModal = true;

    function quranLab() {
        return window.QuranLabRecitation || null;
    }

    function recitationInfo() {
        return {
            surah: Number(CONFIG.surahNumber),
            ayahFrom: Number(CONFIG.ayahFrom),
            ayahTo: Number(CONFIG.ayahTo),
            expectedText: CONFIG.expectedText || '',
        };
    }

    function setShowResultVisible(visible) {
        var button = document.getElementById('showResultBtn');
        if (button) button.hidden = !visible;
    }

    function openSubmissionResultModal() {
        var modal = document.getElementById('submissionResultModal');
        var target = document.getElementById('submissionAnalysisResults');
        if (!modal || !lastReport || !target || !quranLab()) return;
        quranLab().renderResult(lastReport, target);
        modal.hidden = false;
        document.body.classList.add('analysis-modal-open');
    }

    function closeSubmissionResultModal() {
        var modal = document.getElementById('submissionResultModal');
        if (modal) modal.hidden = true;
        document.body.classList.remove('analysis-modal-open');
    }

    function setAnalysisLoading(loading) {
        var spinner = document.getElementById('quranLabSpinner');
        var loadingEl = document.getElementById('submissionAnalysisLoading');
        var resultsEl = document.getElementById('submissionAnalysisResults');
        if (spinner) spinner.hidden = !loading;
        if (loadingEl) loadingEl.hidden = !loading;
        if (resultsEl) resultsEl.hidden = !!loading;
        // Full-screen loader, same design as page navigation.
        if (loading) {
            if (typeof window.showPageLoader === 'function') {
                window.showPageLoader('Checking your recitation…');
            }
        } else if (typeof window.hidePageLoader === 'function') {
            window.hidePageLoader();
        }
    }

    function openSubmissionLoadingModal() {
        var modal = document.getElementById('submissionResultModal');
        if (!modal) return;
        setAnalysisLoading(true);
        modal.hidden = false;
        document.body.classList.add('analysis-modal-open');
    }

    function storeReport(report) {
        setAnalysisLoading(false);
        lastReport = report || null;
        var analysis = document.getElementById('quranlabAnalysis');
        var transcription = document.getElementById('transcriptionInput');
        if (analysis) {
            analysis.value = report ? JSON.stringify(report) : '';
        }
        if (transcription) {
            transcription.value = report && report.heard_text ? report.heard_text : '';
        }
        setShowResultVisible(!!lastReport);
        if (lastReport && autoOpenModal) {
            openSubmissionResultModal();
        }
        return report;
    }

    function setSubmitState(label, disabled) {
        var button = document.getElementById('submitBtn');
        if (!button) return;
        button.disabled = !!disabled;
        button.innerHTML = label;
    }

    var micLevelRaf = null;
    var micLevelCtx = null;
    var micLevelAnalyser = null;

    function startMicLevel(stream) {
        try {
            stopMicLevel();
            document.body.classList.add('is-recording-mic');
            var AudioContextClass = window.AudioContext || window.webkitAudioContext;
            micLevelCtx = new AudioContextClass();
            var source = micLevelCtx.createMediaStreamSource(stream);
            micLevelAnalyser = micLevelCtx.createAnalyser();
            micLevelAnalyser.fftSize = 512;
            source.connect(micLevelAnalyser);
            var data = new Uint8Array(micLevelAnalyser.fftSize);
            var bar = document.getElementById('micLevelBar');
            var tick = function () {
                if (!micLevelAnalyser) return;
                micLevelAnalyser.getByteTimeDomainData(data);
                var sum = 0;
                for (var i = 0; i < data.length; i++) {
                    var v = (data[i] - 128) / 128;
                    sum += v * v;
                }
                var rms = Math.sqrt(sum / data.length);
                if (bar) bar.style.width = Math.min(100, Math.round(rms * 220)) + '%';
                micLevelRaf = requestAnimationFrame(tick);
            };
            tick();
        } catch (error) {
            console.warn('Mic level meter unavailable:', error);
        }
    }

    function stopMicLevel() {
        document.body.classList.remove('is-recording-mic');
        if (micLevelRaf) cancelAnimationFrame(micLevelRaf);
        micLevelRaf = null;
        if (micLevelAnalyser) {
            try { micLevelAnalyser.disconnect(); } catch (e) { /* already disconnected */ }
            micLevelAnalyser = null;
        }
        if (micLevelCtx) {
            micLevelCtx.close().catch(function () {});
            micLevelCtx = null;
        }
        var bar = document.getElementById('micLevelBar');
        if (bar) bar.style.width = '0%';
    }

    function stopStreams() {
        stopMicLevel();
        if (audioStream) {
            audioStream.getTracks().forEach(function (track) {
                track.stop();
            });
            audioStream = null;
        }
    }

    async function startRecording() {
        var startButton = document.getElementById('startRecordBtn');
        if (startButton && startButton.disabled) return;
        if (startButton) startButton.disabled = true; // immediate double-click guard
        try {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                throw new Error('This browser does not support microphone recording.');
            }
            // Disable noise suppression + AGC (they pump gain down after a
            // loud start and swallow quiet tails); keep echo cancellation.
            audioStream = await navigator.mediaDevices.getUserMedia({
                audio: { echoCancellation: true, noiseSuppression: false, autoGainControl: false },
            });
            startMicLevel(audioStream);
            var mimeType = MediaRecorder.isTypeSupported('audio/webm;codecs=opus')
                ? 'audio/webm;codecs=opus'
                : '';
            mediaRecorder = new MediaRecorder(audioStream, mimeType ? { mimeType: mimeType } : undefined);
            audioChunks = [];
            audioBlob = null;

            var heardInput = document.getElementById('transcriptionInput');
            var analysisInput = document.getElementById('quranlabAnalysis');
            if (heardInput) heardInput.value = '';
            if (analysisInput) analysisInput.value = '';
            lastReport = null;
            setShowResultVisible(false);
            setAnalysisLoading(false);
            closeSubmissionResultModal();
            if (quranLab()) {
                quranLab().clear();
                await quranLab().start(audioStream, recitationInfo());
            }

            mediaRecorder.ondataavailable = function (event) {
                if (event.data && event.data.size > 0) audioChunks.push(event.data);
            };
            mediaRecorder.onstop = function () {
                audioBlob = new Blob(audioChunks, { type: mediaRecorder.mimeType || 'audio/webm' });
                if (!audioBlob.size) return;

                var player = document.getElementById('audioPlayer');
                var playback = document.getElementById('audioPlayback');
                if (player) {
                    if (player.src && player.src.indexOf('blob:') === 0) URL.revokeObjectURL(player.src);
                    player.src = URL.createObjectURL(audioBlob);
                }
                if (playback) playback.hidden = false;

                var reader = new FileReader();
                reader.onloadend = function () {
                    var hidden = document.getElementById('recordedAudio');
                    if (hidden) hidden.value = reader.result;
                };
                reader.readAsDataURL(audioBlob);
            };

            mediaRecorder.start(1000);
            recordingSeconds = 0;
            var startButton = document.getElementById('startRecordBtn');
            var stopButton = document.getElementById('stopRecordBtn');
            var status = document.getElementById('recordingStatus');
            var timer = document.getElementById('recordingTimer');
            if (startButton) startButton.disabled = true;
            if (stopButton) stopButton.disabled = false;
            if (status) {
                status.textContent = 'Recording in progress…';
                status.style.color = '#ff8b80';
            }
            if (timer) timer.textContent = '00:00';
            recordingInterval = setInterval(function () {
                recordingSeconds++;
                var minutes = Math.floor(recordingSeconds / 60).toString().padStart(2, '0');
                var seconds = (recordingSeconds % 60).toString().padStart(2, '0');
                if (timer) timer.textContent = minutes + ':' + seconds;
            }, 1000);
        } catch (error) {
            console.error('Recording error:', error);
            stopStreams();
            if (startButton) startButton.disabled = false;
            alert(error && error.message ? error.message : 'Microphone access failed.');
        }
    }

    function stopRecording() {
        if (mediaRecorder && mediaRecorder.state !== 'inactive') mediaRecorder.stop();
        if (quranLab()) {
            setAnalysisLoading(true);
            analysisPromise = quranLab().stop()
                .then(storeReport)
                .catch(function (error) {
                    console.error('Quran Lab recording check failed:', error);
                    closeSubmissionResultModal();
                    setShowResultVisible(false);
                    return null;
                })
                .finally(function () {
                    analysisPromise = null;
                    setAnalysisLoading(false);
                    var sb = document.getElementById('startRecordBtn');
                    if (sb) sb.disabled = false;
                });
        } else {
            var sb2 = document.getElementById('startRecordBtn');
            if (sb2) sb2.disabled = false;
        }
        stopStreams();
        if (recordingInterval) {
            clearInterval(recordingInterval);
            recordingInterval = null;
        }
        var startButton = document.getElementById('startRecordBtn');
        var stopButton = document.getElementById('stopRecordBtn');
        var status = document.getElementById('recordingStatus');
        // Start stays disabled until the analysis finishes (in the finally
        // above) so a quick re-record can't open a second SDK session.
        if (stopButton) stopButton.disabled = true;
        if (status) {
            status.textContent = 'Recording completed';
            status.style.color = '#58e3b0';
        }
    }

    function deleteRecording() {
        if (mediaRecorder && mediaRecorder.state !== 'inactive') stopRecording();
        stopStreams();
        audioBlob = null;
        audioChunks = [];
        recordingSeconds = 0;

        var timer = document.getElementById('recordingTimer');
        var playback = document.getElementById('audioPlayback');
        var player = document.getElementById('audioPlayer');
        var audioInput = document.getElementById('recordedAudio');
        var heardInput = document.getElementById('transcriptionInput');
        var analysisInput = document.getElementById('quranlabAnalysis');
        var status = document.getElementById('recordingStatus');
        if (timer) timer.textContent = '00:00';
        if (playback) playback.hidden = true;
        if (player) {
            if (player.src && player.src.indexOf('blob:') === 0) URL.revokeObjectURL(player.src);
            player.removeAttribute('src');
        }
        if (audioInput) audioInput.value = '';
        if (heardInput) heardInput.value = '';
        if (analysisInput) analysisInput.value = '';
        if (status) {
            status.textContent = 'Ready to record';
            status.style.color = '#a5afc4';
        }
        lastReport = null;
        setShowResultVisible(false);
        setAnalysisLoading(false);
        closeSubmissionResultModal();
        if (quranLab()) quranLab().clear();
    }

    function resetForRerecord() {
        deleteRecording();
        var fileInput = document.getElementById('audioFileInput');
        var fileName = document.getElementById('selectedFileName');
        if (fileInput) fileInput.value = '';
        if (fileName) fileName.textContent = '';
        showRecordingInterface();
    }

    function showRecordingInterface() {
        var recorder = document.getElementById('recordingInterface');
        var upload = document.getElementById('uploadInterface');
        var fileInput = document.getElementById('audioFileInput');
        var fileName = document.getElementById('selectedFileName');
        if (recorder) recorder.hidden = false;
        if (upload) upload.hidden = true;
        if (fileInput) fileInput.value = '';
        if (fileName) fileName.textContent = '';
        var audioInput = document.getElementById('recordedAudio');
        var analysisInput = document.getElementById('quranlabAnalysis');
        if (audioInput) audioInput.value = '';
        if (analysisInput) analysisInput.value = '';
    }

    function showUploadInterface() {
        var recorder = document.getElementById('recordingInterface');
        var upload = document.getElementById('uploadInterface');
        if (recorder) recorder.hidden = true;
        if (upload) upload.hidden = false;
        deleteRecording();
    }

    function showFileName(input) {
        var file = input && input.files && input.files[0] ? input.files[0] : null;
        var label = document.getElementById('selectedFileName');
        var analysisInput = document.getElementById('quranlabAnalysis');
        var transcriptionInput = document.getElementById('transcriptionInput');
        if (!file) {
            if (label) label.textContent = '';
            if (analysisInput) analysisInput.value = '';
            if (transcriptionInput) transcriptionInput.value = '';
            return;
        }

        if (label) label.textContent = 'Selected: ' + file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
        if (!quranLab()) return;
        setAnalysisLoading(true);
        analysisPromise = quranLab().analyzeBlob(file, recitationInfo())
            .then(storeReport)
            .catch(function (error) {
                console.error('Quran Lab file check failed:', error);
                closeSubmissionResultModal();
                setShowResultVisible(false);
                return null;
            })
            .finally(function () {
                analysisPromise = null;
                setAnalysisLoading(false);
            });
    }

    function wireForm() {
        var form = document.getElementById('submissionForm');
        if (!form) return;
        form.addEventListener('submit', async function (event) {
            if (IS_VOICE && mediaRecorder && mediaRecorder.state === 'recording') {
                event.preventDefault();
                autoOpenModal = false; // submitting now — don't flash the feedback modal
                stopRecording();
                if (analysisPromise) await analysisPromise;
                form.requestSubmit(event.submitter);
                return;
            }
            if (IS_VOICE && analysisPromise) {
                event.preventDefault();
                autoOpenModal = false;
                var submitter = event.submitter;
                await analysisPromise;
                form.requestSubmit(submitter);
                return;
            }

            if (IS_VOICE) {
                var method = document.querySelector('input[name="submission_method"]:checked');
                var recorded = document.getElementById('recordedAudio');
                var fileInput = document.getElementById('audioFileInput');
                var uploaded = fileInput && fileInput.files && fileInput.files.length > 0;
                if (method && method.value === 'record' && !(recorded && recorded.value) && !HAS_CURRENT_AUDIO) {
                    event.preventDefault();
                    alert('Please record your audio before submitting.');
                    return;
                }
                if (method && method.value === 'upload' && !uploaded && !HAS_CURRENT_AUDIO) {
                    event.preventDefault();
                    alert('Please choose an audio file before submitting.');
                    return;
                }
            }

            var overlay = document.getElementById('submittingOverlay');
            if (overlay) {
                overlay.hidden = false;
                overlay.classList.add('is-active');
                var copy = overlay.querySelector('p');
                if (copy) copy.textContent = 'Saving your submission…';
            }
            setSubmitState('Submitting…', true);
        });
    }

    window.startRecording = startRecording;
    window.stopRecording = stopRecording;
    window.deleteRecording = deleteRecording;
    window.resetForRerecord = resetForRerecord;
    window.showRecordingInterface = showRecordingInterface;
    window.showUploadInterface = showUploadInterface;
    window.showFileName = showFileName;
    window.openSubmissionResultModal = openSubmissionResultModal;
    window.closeSubmissionResultModal = closeSubmissionResultModal;
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeSubmissionResultModal();
    });
    window.addEventListener('DOMContentLoaded', wireForm);
})();
