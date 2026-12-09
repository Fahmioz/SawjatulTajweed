/* Assignment recording: live word tracking + pre-submit AI check. */
(function () {
    'use strict';

    var CONFIG = window.ASSIGNMENT_SUBMIT_CONFIG || {};
    var CSRF = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '';
    var PREVIEW_URL = CONFIG.previewUrl || '';
    var EXPECTED_TEXT = CONFIG.expectedText || '';
    var IS_VOICE = !!CONFIG.isVoice;
    var HAS_CURRENT_AUDIO = !!CONFIG.hasCurrentAudio;
    var DEFAULT_SUBMIT_LABEL = CONFIG.defaultSubmitLabel || 'Submit Assignment';

    var mediaRecorder = null;
    var audioChunks = [];
    var audioBlob = null;
    var audioStream = null;
    var recordingInterval = null;
    var recordingSeconds = 0;

    var previewToken = null;
    var previewBusy = false;
    var previewTimer = null;
    var previewStartedAt = 0;

    var liveRecognition = null;
    var liveActive = false;
    var liveFinalWords = [];
    var liveFinalized = false;

    /* ---------------------------------------------------------------- */
    /* Arabic helpers                                                    */
    /* ---------------------------------------------------------------- */

    function normalizeArabic(value) {
        var text = String(value || '')
            .replace(/[\u064B-\u065F\u0610-\u061A]/g, '')
            .replace(/\u0640/g, '')
            .replace(/[ىي]\u0670/g, 'ا')
            .replace(/\u0670/g, '')
            .replace(/[\u0660-\u0669\u06F0-\u06F9]/g, '')
            .replace(/[\u0671أإآٱء]/g, 'ا')
            .replace(/ئ/g, 'ي')
            .replace(/ؤ/g, 'و')
            .replace(/ة/g, 'ه')
            .replace(/ى/g, 'ي')
            .replace(/[\u06D6-\u06FF]/g, '')
            .replace(/[^\u0600-\u06FF]/g, '');

        // An alef in the middle of a word is an optional long vowel. Removing
        // it lets "الرحمن" match "الرحمان" without weakening consonants.
        var previous;
        do {
            previous = text;
            text = text.replace(/([\u0600-\u06FF])ا([\u0600-\u06FF])/g, '$1$2');
        } while (text !== previous);

        return text.trim();
    }

    function lcsLength(a, b) {
        var n = a.length;
        var m = b.length;
        var previous = new Array(m + 1).fill(0);

        for (var i = 1; i <= n; i++) {
            var current = new Array(m + 1).fill(0);
            for (var j = 1; j <= m; j++) {
                current[j] = a.charAt(i - 1) === b.charAt(j - 1)
                    ? previous[j - 1] + 1
                    : Math.max(previous[j], current[j - 1]);
            }
            previous = current;
        }

        return previous[m];
    }

    function similarity(a, b) {
        if (!a || !b) {
            return 0;
        }
        return (2 * lcsLength(a, b)) / (a.length + b.length);
    }

    var EXPECTED_WORDS = (function () {
        var words = String(EXPECTED_TEXT || '').replace(/۝/g, ' ').split(/\s+/);
        var result = [];

        words.forEach(function (word) {
            var clean = word.replace(/۝/g, '').trim();
            var norm = normalizeArabic(clean);
            if (!norm) {
                return;
            }

            result.push({
                text: clean,
                norm: norm,
                madd: /[\u064E\u064F\u0650][اويآى]/.test(clean) || clean.indexOf('\u0670') !== -1,
            });
        });

        return result;
    })();

    function pairGap(expectedGap, heardGap, items) {
        var count = Math.max(expectedGap.length, heardGap.length);

        for (var k = 0; k < count; k++) {
            var expected = expectedGap[k] || null;
            var heard = heardGap[k] || null;

            if (expected && heard) {
                var score = similarity(expected.norm, heard.norm);
                items.push({
                    expected: expected,
                    heard: heard,
                    status: score >= 0.55 ? 'near' : 'substitution',
                    similarity: score,
                });
            } else if (expected) {
                items.push({ expected: expected, heard: null, status: 'missing' });
            } else if (heard) {
                items.push({ expected: null, heard: heard, status: 'extra' });
            }
        }
    }

    function alignWords(spokenWords) {
        var heard = [];

        spokenWords.forEach(function (word) {
            var norm = normalizeArabic(word);
            if (norm) {
                heard.push({ text: word, norm: norm });
            }
        });

        var n = EXPECTED_WORDS.length;
        var m = heard.length;
        var items = [];

        if (!n || !m) {
            EXPECTED_WORDS.forEach(function (word) {
                items.push({ expected: word, heard: null, status: 'missing' });
            });
            return items;
        }

        var dp = [];
        for (var row = 0; row <= n; row++) {
            dp.push(new Array(m + 1).fill(0));
        }

        for (var i = n - 1; i >= 0; i--) {
            for (var j = m - 1; j >= 0; j--) {
                dp[i][j] = EXPECTED_WORDS[i].norm === heard[j].norm
                    ? dp[i + 1][j + 1] + 1
                    : Math.max(dp[i + 1][j], dp[i][j + 1]);
            }
        }

        var a = 0;
        var b = 0;

        while (a < n && b < m) {
            if (EXPECTED_WORDS[a].norm === heard[b].norm) {
                items.push({ expected: EXPECTED_WORDS[a], heard: heard[b], status: 'match' });
                a++;
                b++;
                continue;
            }

            var expectedGap = [];
            var heardGap = [];

            while (a < n && b < m && EXPECTED_WORDS[a].norm !== heard[b].norm) {
                if (dp[a + 1][b] >= dp[a][b + 1]) {
                    expectedGap.push(EXPECTED_WORDS[a]);
                    a++;
                } else {
                    heardGap.push(heard[b]);
                    b++;
                }
            }

            if (a < n && b < m) {
                pairGap(expectedGap, heardGap, items);
            } else {
                while (a < n) {
                    expectedGap.push(EXPECTED_WORDS[a]);
                    a++;
                }
                while (b < m) {
                    heardGap.push(heard[b]);
                    b++;
                }
                pairGap(expectedGap, heardGap, items);
            }
        }

        while (a < n) {
            items.push({ expected: EXPECTED_WORDS[a], heard: null, status: 'missing' });
            a++;
        }

        while (b < m) {
            items.push({ expected: null, heard: heard[b], status: 'extra' });
            b++;
        }

        return items;
    }

    /* ---------------------------------------------------------------- */
    /* Live word tracking                                                */
    /* ---------------------------------------------------------------- */

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function renderLive(finalize) {
        var box = document.getElementById('liveWords');
        var progress = document.getElementById('liveProgress');
        if (!box || !progress) {
            return;
        }

        if (!EXPECTED_WORDS.length) {
            box.innerHTML = '';
            progress.textContent = '';
            return;
        }

        var items = alignWords(liveFinalWords).filter(function (item) {
            return item.expected;
        });

        var heardCount = items.filter(function (item) {
            return item.status === 'match' || item.status === 'near' || item.status === 'substitution';
        }).length;

        progress.textContent = heardCount + ' / ' + EXPECTED_WORDS.length + ' words';

        box.innerHTML = items.map(function (item) {
            var state = 'pending';
            if (item.status === 'match') {
                state = 'match';
            } else if (item.status === 'near') {
                state = 'near';
            } else if (item.status === 'substitution') {
                state = 'substitution';
            } else if (item.status === 'missing' && finalize) {
                state = 'missing';
            }

            var heard = (item.heard && item.status !== 'match')
                ? '<span class="live-word-heard">' + escapeHtml(item.heard.text) + '</span>'
                : '';
            var tag = item.expected.madd
                ? '<span class="live-word-tag">madd</span>'
                : '';
            var title = item.heard
                ? ' title="AI heard: ' + escapeHtml(item.heard.text) + '"'
                : '';

            return '<span class="live-word is-' + state + '"' + title + '>'
                + '<span class="live-word-text">' + escapeHtml(item.expected.text) + '</span>'
                + tag
                + heard
                + '</span>';
        }).join('');
    }

    function startLiveRecognition() {
        var SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRecognition) {
            return false;
        }

        try {
            liveRecognition = new SpeechRecognition();
            liveRecognition.lang = 'ar-SA';
            liveRecognition.continuous = true;
            liveRecognition.interimResults = true;
            liveRecognition.maxAlternatives = 1;

            liveRecognition.onresult = function (event) {
                var interim = '';

                for (var i = event.resultIndex; i < event.results.length; i++) {
                    var transcript = event.results[i][0].transcript.trim();
                    if (event.results[i].isFinal) {
                        liveFinalWords = liveFinalWords.concat(transcript.split(/\s+/).filter(Boolean));
                    } else {
                        interim += transcript + ' ';
                    }
                }

                var interimBox = document.getElementById('liveInterim');
                if (interimBox) {
                    interimBox.hidden = !interim.trim();
                    interimBox.textContent = interim.trim();
                }

                renderLive(false);
            };

            liveRecognition.onerror = function () {
                // Recording and the post-recording AI check still work.
            };

            liveRecognition.onend = function () {
                if (liveActive) {
                    try {
                        liveRecognition.start();
                    } catch (error) {
                        // Ignore restart races.
                    }
                }
            };

            liveRecognition.start();
            return true;
        } catch (error) {
            liveRecognition = null;
            return false;
        }
    }

    function beginLiveTracking() {
        var panel = document.getElementById('liveRecitation');
        if (!panel || !EXPECTED_WORDS.length) {
            return;
        }

        if (window.QuranLabRecitation) {
            window.QuranLabRecitation.start().catch(function (error) {
                console.warn('Quran Lab SDK listening unavailable:', error);
            });
        }

        if (!(window.SpeechRecognition || window.webkitSpeechRecognition)) {
            return;
        }

        liveActive = true;
        liveFinalized = false;
        liveFinalWords = [];
        panel.hidden = false;

        var words = document.getElementById('liveWords');
        var progress = document.getElementById('liveProgress');
        var status = document.getElementById('liveStatusText');
        var interim = document.getElementById('liveInterim');

        if (words) {
            words.innerHTML = '';
        }
        if (progress) {
            progress.textContent = EXPECTED_WORDS.length ? '0 / ' + EXPECTED_WORDS.length + ' words' : '';
        }
        if (status) {
            status.textContent = 'Listening…';
        }
        if (interim) {
            interim.hidden = true;
            interim.textContent = '';
        }

        if (!startLiveRecognition()) {
            liveActive = false;
            panel.hidden = true;
        }
    }

    function finishLiveTracking() {
        liveActive = false;
        liveFinalized = true;

        if (window.QuranLabRecitation) {
            window.QuranLabRecitation.finish().catch(function (error) {
                console.warn('Quran Lab SDK finish unavailable:', error);
            });
        }

        if (liveRecognition) {
            try {
                liveRecognition.stop();
            } catch (error) {
                // Ignore.
            }
        }

        var status = document.getElementById('liveStatusText');
        var interim = document.getElementById('liveInterim');
        if (status) {
            status.textContent = 'Recording finished — checking with AI…';
        }
        if (interim) {
            interim.hidden = true;
        }

        renderLive(true);
    }

    /* ---------------------------------------------------------------- */
    /* Recording                                                         */
    /* ---------------------------------------------------------------- */

    function setSubmitState(label, disabled) {
        var button = document.getElementById('submitBtn');
        if (!button) {
            return;
        }

        if (label) {
            button.innerHTML = '<i class="fas fa-paper-plane" aria-hidden="true"></i> ' + label;
        }
        button.disabled = !!disabled;
        button.style.opacity = disabled ? '0.6' : '';
        button.style.cursor = disabled ? 'not-allowed' : '';
    }

    function setPreviewLoading(show, message) {
        var shell = document.getElementById('previewShell');
        var loading = document.getElementById('previewLoading');
        var result = document.getElementById('previewResult');
        if (!shell || !loading || !result) {
            return;
        }

        shell.hidden = false;
        loading.hidden = !show;

        if (show) {
            var text = document.getElementById('previewLoadingText');
            if (text && message) {
                text.textContent = message;
            }
            result.innerHTML = '';
        }
    }

    function startPreviewTimer() {
        var elapsed = document.getElementById('previewElapsed');
        previewStartedAt = Date.now();

        if (!elapsed) {
            return;
        }

        elapsed.hidden = false;
        elapsed.textContent = 'Elapsed: 0s';

        if (previewTimer) {
            clearInterval(previewTimer);
        }

        previewTimer = setInterval(function () {
            var seconds = Math.round((Date.now() - previewStartedAt) / 1000);
            elapsed.textContent = 'Elapsed: ' + seconds + 's';
        }, 1000);
    }

    function stopPreviewTimer() {
        var elapsed = document.getElementById('previewElapsed');

        if (previewTimer) {
            clearInterval(previewTimer);
            previewTimer = null;
        }

        if (elapsed) {
            elapsed.hidden = true;
        }
    }

    function clearPreview() {
        stopPreviewTimer();
        previewToken = null;
        previewBusy = false;
        liveFinalized = false;
        liveFinalWords = [];

        var token = document.getElementById('previewToken');
        var shell = document.getElementById('previewShell');
        var gate = document.getElementById('previewGate');
        var result = document.getElementById('previewResult');
        var loading = document.getElementById('previewLoading');
        var livePanel = document.getElementById('liveRecitation');
        var button = document.getElementById('submitBtn');

        if (token) {
            token.value = '';
        }
        if (shell) {
            shell.hidden = true;
        }
        if (gate) {
            gate.hidden = true;
        }
        if (result) {
            result.innerHTML = '';
        }
        if (loading) {
            loading.hidden = true;
        }
        if (livePanel) {
            livePanel.hidden = true;
        }
        if (button) {
            button.disabled = false;
            button.style.opacity = '';
            button.style.cursor = '';
            button.innerHTML = '<i class="fas fa-paper-plane" aria-hidden="true"></i> ' + DEFAULT_SUBMIT_LABEL;
        }
    }

    function stopStreams() {
        if (audioStream) {
            audioStream.getTracks().forEach(function (track) {
                track.stop();
            });
            audioStream = null;
        }
    }

    async function startRecording() {
        if (previewBusy) {
            return;
        }

        try {
            clearPreview();
            audioStream = await navigator.mediaDevices.getUserMedia({ audio: true });
            mediaRecorder = new MediaRecorder(audioStream);
            audioChunks = [];
            audioBlob = null;

            mediaRecorder.ondataavailable = function (event) {
                if (event.data && event.data.size > 0) {
                    audioChunks.push(event.data);
                }
            };

            mediaRecorder.onstop = function () {
                audioBlob = new Blob(audioChunks, { type: 'audio/webm;codecs=opus' });

                if (!audioBlob.size) {
                    return;
                }

                var audioUrl = URL.createObjectURL(audioBlob);
                var player = document.getElementById('audioPlayer');
                var playback = document.getElementById('audioPlayback');
                if (player) {
                    player.src = audioUrl;
                }
                if (playback) {
                    playback.hidden = false;
                }

                var reader = new FileReader();
                reader.readAsDataURL(audioBlob);
                reader.onloadend = function () {
                    var hidden = document.getElementById('recordedAudio');
                    if (hidden) {
                        hidden.value = reader.result;
                    }
                };

                runPreview(audioBlob, 'recitation.webm');
            };

            mediaRecorder.start(1000);
            recordingSeconds = 0;

            var startButton = document.getElementById('startRecordBtn');
            var stopButton = document.getElementById('stopRecordBtn');
            var status = document.getElementById('recordingStatus');
            var timer = document.getElementById('recordingTimer');

            if (startButton) {
                startButton.disabled = true;
            }
            if (stopButton) {
                stopButton.disabled = false;
            }
            if (status) {
                status.textContent = '🔴 Recording in progress...';
                status.style.color = '#ff8b80';
            }
            if (timer) {
                timer.textContent = '00:00';
            }

            beginLiveTracking();

            recordingInterval = setInterval(function () {
                recordingSeconds++;
                var minutes = Math.floor(recordingSeconds / 60).toString().padStart(2, '0');
                var seconds = (recordingSeconds % 60).toString().padStart(2, '0');
                if (timer) {
                    timer.textContent = minutes + ':' + seconds;
                }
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

        stopStreams();
        finishLiveTracking();

        if (recordingInterval) {
            clearInterval(recordingInterval);
            recordingInterval = null;
        }

        var startButton = document.getElementById('startRecordBtn');
        var stopButton = document.getElementById('stopRecordBtn');
        var status = document.getElementById('recordingStatus');

        if (startButton) {
            startButton.disabled = false;
        }
        if (stopButton) {
            stopButton.disabled = true;
        }
        if (status) {
            status.textContent = '✅ Recording completed';
            status.style.color = '#58e3b0';
        }
    }

    function deleteRecording() {
        stopStreams();

        if (liveRecognition) {
            try {
                liveRecognition.stop();
            } catch (error) {
                // Ignore.
            }
        }
        liveActive = false;

        audioBlob = null;
        audioChunks = [];
        recordingSeconds = 0;

        if (recordingInterval) {
            clearInterval(recordingInterval);
            recordingInterval = null;
        }

        var timer = document.getElementById('recordingTimer');
        var playback = document.getElementById('audioPlayback');
        var player = document.getElementById('audioPlayer');
        var hidden = document.getElementById('recordedAudio');
        var status = document.getElementById('recordingStatus');

        if (timer) {
            timer.textContent = '00:00';
        }
        if (playback) {
            playback.hidden = true;
        }
        if (player) {
            player.src = '';
        }
        if (hidden) {
            hidden.value = '';
        }
        if (status) {
            status.textContent = 'Ready to record';
            status.style.color = '#a5afc4';
        }

        clearPreview();
    }

    function resetForRerecord() {
        deleteRecording();
        var fileInput = document.getElementById('audioFileInput');
        if (fileInput) {
            fileInput.value = '';
        }
        var fileName = document.getElementById('selectedFileName');
        if (fileName) {
            fileName.textContent = '';
        }

        var recorder = document.getElementById('recordingInterface');
        if (recorder) {
            recorder.hidden = false;
            recorder.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        var status = document.getElementById('recordingStatus');
        if (status) {
            status.textContent = 'Ready to record';
            status.style.color = '#a5afc4';
        }
    }

    /* ---------------------------------------------------------------- */
    /* Pre-submit AI check                                               */
    /* ---------------------------------------------------------------- */

    function issueText(issue) {
        if (typeof issue === 'string') {
            return issue;
        }
        if (issue && typeof issue === 'object') {
            return issue.description || issue.issue || issue.message || JSON.stringify(issue);
        }
        return String(issue || '');
    }

    function renderPreview(analysis) {
        var result = document.getElementById('previewResult');
        if (!result) {
            return;
        }

        var alignment = analysis.alignment || {};
        var summary = alignment.summary || {};
        var items = (alignment.items || []).filter(function (item) {
            return item.expected;
        });

        var chips = items.map(function (item) {
            var state = item.status === 'match' ? 'match'
                : item.status === 'near' ? 'near'
                    : item.status === 'substitution' ? 'substitution'
                        : 'missing';

            var heard = (item.heard && item.status !== 'match')
                ? '<span class="word-chip-heard">heard: ' + escapeHtml(item.heard) + '</span>'
                : '';
            var title = item.heard
                ? ' title="AI heard: ' + escapeHtml(item.heard) + '"'
                : '';

            return '<span class="word-chip word-chip--' + state + '"' + title + '>'
                + '<span class="word-chip-text">' + escapeHtml(item.expected) + '</span>'
                + heard
                + '</span>';
        }).join('');

        var score = analysis.score == null ? '—' : analysis.score;
        var wordAccuracy = analysis.word_accuracy == null ? null : analysis.word_accuracy;

        var rules = (analysis.rules || []).map(function (rule) {
            var percentage = rule.applicable && rule.percentage != null
                ? '<span class="rule-pct">' + Math.round(rule.percentage) + '%</span>'
                : '<span class="rule-pct rule-pct--na">N/A</span>';

            var meter = rule.applicable && rule.percentage != null
                ? '<div class="rule-meter"><span style="width:' + Math.max(0, Math.min(100, rule.percentage)) + '%"></span></div>'
                : '';

            var issues = (rule.issues || []).map(function (issue) {
                return '<li>' + escapeHtml(issueText(issue)) + '</li>';
            }).join('');

            return '<div class="rule-card' + (rule.applicable ? '' : ' rule-card--na') + '">'
                + '<div class="rule-card-head">'
                + '<span class="rule-name"><i class="fas ' + escapeHtml(rule.icon || 'fa-circle') + '" aria-hidden="true"></i> ' + escapeHtml(rule.label) + '</span>'
                + percentage
                + '</div>'
                + meter
                + '<p class="rule-summary">' + escapeHtml(rule.summary || (rule.applicable ? '' : 'Not present in this passage.')) + '</p>'
                + (issues ? '<ul class="rule-issues">' + issues + '</ul>' : '')
                + '</div>';
        }).join('');

        var applicableRules = (analysis.rules || []).filter(function (rule) {
            return rule.applicable;
        });

        var rulesBlock = '';
        if ((analysis.rules || []).length) {
            rulesBlock = '<div class="transcription-panel rule-panel">'
                + '<div class="info-label"><i class="fas fa-chart-simple" aria-hidden="true"></i> Tajweed Rule Check</div>';

            if (!applicableRules.length) {
                rulesBlock += '<p class="rule-summary">Madd, Idgham Bila Ghunnah and Idgham Bi Ghunnah are not present in this passage.</p>';
            } else {
                rulesBlock += '<div class="rule-grid">' + rules + '</div>';

                var maddRule = applicableRules.filter(function (rule) {
                    return rule.key === 'madd_analysis';
                });

                if (maddRule.length) {
                    rulesBlock += '<p class="check-note check-note--subtle">'
                        + '<i class="fas fa-circle-info" aria-hidden="true"></i>'
                        + '<span>Madd is checked from the words the recognizer heard, not by measuring how long the vowel was held. A correct elongation can still be marked missed when a word is misheard.</span>'
                        + '</p>';
                }
            }

            rulesBlock += '</div>';
        }

        var feedback = analysis.ai_feedback || {};
        var improvements = (feedback.improvements || []).map(function (improvement) {
            if (typeof improvement === 'string') {
                return '<li>' + escapeHtml(improvement) + '</li>';
            }

            var issue = improvement && improvement.issue ? improvement.issue : '';
            var suggestion = improvement && improvement.suggestion ? improvement.suggestion : '';
            return '<li><strong>' + escapeHtml(issue) + '</strong>'
                + (suggestion ? '<span>' + escapeHtml(suggestion) + '</span>' : '')
                + '</li>';
        }).join('');

        var feedbackBlock = '';
        if (feedback.summary || improvements || feedback.next_steps) {
            feedbackBlock = '<div class="transcription-panel">'
                + '<div class="info-label"><i class="fas fa-robot" aria-hidden="true"></i> AI Practice Feedback</div>'
                + '<div class="feedback-box">'
                + (feedback.summary ? '<p class="feedback-text">' + escapeHtml(feedback.summary) + '</p>' : '')
                + (improvements ? '<ul class="ai-improvements">' + improvements + '</ul>' : '')
                + (feedback.next_steps ? '<p class="feedback-text preview-next-step"><strong>Next step:</strong> ' + escapeHtml(feedback.next_steps) + '</p>' : '')
                + '</div>'
                + '</div>';
        }

        var heardBlock = analysis.heard
            ? '<div class="check-block">'
                + '<div class="check-label">What the AI heard</div>'
                + '<div class="heard-line" dir="rtl" lang="ar">' + escapeHtml(analysis.heard) + '</div>'
                + '</div>'
            : '';

        result.innerHTML = '<div class="assignment-page preview-embed">'
            + '<div class="preview-intro">'
            + '<strong><i class="fas fa-headphones-simple" aria-hidden="true"></i> Review before submitting</strong>'
            + '<span>Your recording is not submitted yet. Re-record if the AI misheard you.</span>'
            + '</div>'
            + '<div class="transcription-panel recitation-check">'
            + '<div class="check-head">'
            + '<div class="info-label"><i class="fas fa-wave-square" aria-hidden="true"></i> AI Recitation Check</div>'
            + '<span class="check-score">' + score + '<small>/100</small></span>'
            + '</div>'
            + '<div class="check-stats">'
            + '<div class="check-stat"><span class="check-stat-label">Words matched</span><span class="check-stat-value">' + (summary.match || 0) + '<small>/' + (summary.expected_words || EXPECTED_WORDS.length) + '</small></span></div>'
            + '<div class="check-stat"><span class="check-stat-label">Close / misheard</span><span class="check-stat-value check-stat-value--warn">' + ((summary.near || 0) + (summary.substitution || 0)) + '</span></div>'
            + '<div class="check-stat"><span class="check-stat-label">Not heard</span><span class="check-stat-value check-stat-value--danger">' + (summary.missing || 0) + '</span></div>'
            + '<div class="check-stat"><span class="check-stat-label">Word accuracy</span><span class="check-stat-value">' + (wordAccuracy == null ? '—' : wordAccuracy + '%') + '</span></div>'
            + '</div>'
            + '<div class="check-block">'
            + '<div class="check-label">Expected words <span class="check-legend"><span class="legend-dot legend-dot--match"></span> matched <span class="legend-dot legend-dot--near"></span> misheard <span class="legend-dot legend-dot--missing"></span> not heard</span></div>'
            + '<div class="word-chips" dir="rtl" lang="ar">' + chips + '</div>'
            + '</div>'
            + heardBlock
            + '<p class="check-note"><i class="fas fa-circle-info" aria-hidden="true"></i> This is an AI practice check, not your teacher\'s grade. Speech recognition can mishear correct recitation, especially letters that sound similar.</p>'
            + '</div>'
            + rulesBlock
            + feedbackBlock
            + '<div class="preview-actions">'
            + '<button type="button" class="btn-record-stop" onclick="resetForRerecord()"><i class="fas fa-rotate-left" aria-hidden="true"></i> Re-record</button>'
            + '<span class="preview-hint">Happy with it? Use <strong>Submit this recitation</strong> below.</span>'
            + '</div>'
            + '</div>';
    }

    function showPreviewError(message) {
        var result = document.getElementById('previewResult');
        var shell = document.getElementById('previewShell');
        if (!result || !shell) {
            return;
        }

        shell.hidden = false;
        result.innerHTML = '<div class="preview-error">'
            + '<i class="fas fa-triangle-exclamation" aria-hidden="true"></i>'
            + '<div><strong>AI check unavailable</strong>'
            + '<p>' + escapeHtml(message || 'The AI check could not finish.') + '</p>'
            + '<p>You can still submit your recording. Your teacher will review it.</p></div>'
            + '</div>';
    }

    async function runPreview(source, filename) {
        if (!IS_VOICE || previewBusy) {
            return;
        }

        previewBusy = true;
        setSubmitState('Checking…', true);
        setPreviewLoading(true, 'Listening for words, Madd and Idgham. This can take up to a minute on a slower computer.');
        startPreviewTimer();

        try {
            var formData = new FormData();
            formData.append('audio_file', source, filename || 'recitation.webm');

            var response = await fetch(PREVIEW_URL, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF,
                    'Accept': 'application/json',
                },
                credentials: 'same-origin',
                body: formData,
            });

            var payload = await response.json().catch(function () {
                return {};
            });

            if (!response.ok || !payload.token || !payload.analysis) {
                throw new Error(payload.error || 'The AI check could not finish.');
            }

            previewToken = payload.token;
            var tokenInput = document.getElementById('previewToken');
            if (tokenInput) {
                tokenInput.value = previewToken;
            }

            setPreviewLoading(false);
            renderPreview(payload.analysis);

            var gate = document.getElementById('previewGate');
            if (gate) {
                gate.hidden = false;
            }

            setSubmitState('Submit this recitation', false);

            var liveStatus = document.getElementById('liveStatusText');
            if (liveStatus) {
                liveStatus.textContent = 'AI check ready';
            }
        } catch (error) {
            previewToken = null;
            setPreviewLoading(false);
            showPreviewError(error && error.message ? error.message : 'The AI check could not finish.');
            setSubmitState('Submit (AI check unavailable)', false);
        } finally {
            previewBusy = false;
            stopPreviewTimer();
        }
    }

    /* ---------------------------------------------------------------- */
    /* Method switching                                                  */
    /* ---------------------------------------------------------------- */

    function showRecordingInterface() {
        var recorder = document.getElementById('recordingInterface');
        var upload = document.getElementById('uploadInterface');
        var fileInput = document.getElementById('audioFileInput');
        var fileName = document.getElementById('selectedFileName');

        if (recorder) {
            recorder.hidden = false;
        }
        if (upload) {
            upload.hidden = true;
        }
        if (fileInput) {
            fileInput.value = '';
        }
        if (fileName) {
            fileName.textContent = '';
        }

        // Leaving an uploaded-file preview behind when switching to recording
        // would submit the wrong audio.
        if (fileInput && fileInput.files && fileInput.files.length === 0 && previewToken) {
            clearPreview();
        }
    }

    function showUploadInterface() {
        var recorder = document.getElementById('recordingInterface');
        var upload = document.getElementById('uploadInterface');

        if (recorder) {
            recorder.hidden = true;
        }
        if (upload) {
            upload.hidden = false;
        }

        deleteRecording();
    }

    function showFileName(input) {
        var file = input && input.files && input.files[0] ? input.files[0] : null;
        var label = document.getElementById('selectedFileName');

        if (!file) {
            if (label) {
                label.textContent = '';
            }
            clearPreview();
            return;
        }

        if (label) {
            var size = (file.size / 1024 / 1024).toFixed(2);
            label.textContent = '✓ Selected: ' + file.name + ' (' + size + ' MB)';
        }

        runPreview(file, file.name);
    }

    /* ---------------------------------------------------------------- */
    /* Form submit                                                       */
    /* ---------------------------------------------------------------- */

    function wireForm() {
        var form = document.getElementById('submissionForm');
        if (!form) {
            return;
        }

        form.addEventListener('submit', function (event) {
            if (IS_VOICE && previewBusy) {
                event.preventDefault();
                alert('The AI check is still running. Please wait for it to finish.');
                return;
            }

            if (IS_VOICE) {
                var method = document.querySelector('input[name="submission_method"]:checked');
                var recorded = document.getElementById('recordedAudio');
                var fileInput = document.getElementById('audioFileInput');
                var uploaded = fileInput && fileInput.files && fileInput.files.length > 0;

                if (previewToken) {
                    // The server already has this exact audio and its analysis.
                    if (recorded) {
                        recorded.value = '';
                    }
                    if (fileInput) {
                        fileInput.disabled = true;
                    }
                } else if (method && method.value === 'record' && !(recorded && recorded.value) && !HAS_CURRENT_AUDIO) {
                    event.preventDefault();
                    alert('⚠️ Please record your audio before submitting.');
                    return;
                } else if (method && method.value === 'upload' && !uploaded && !HAS_CURRENT_AUDIO) {
                    event.preventDefault();
                    alert('⚠️ Please either record your recitation or upload an audio file before submitting.');
                    return;
                }
            }

            var overlay = document.getElementById('submittingOverlay');
            if (overlay) {
                overlay.hidden = false;
                overlay.classList.add('is-active');

                var copy = overlay.querySelector('p');
                if (copy) {
                    if (!IS_VOICE) {
                        copy.innerHTML = 'Saving your response…';
                    } else {
                        copy.innerHTML = previewToken
                            ? 'Saving your checked recitation…'
                            : 'Analyzing your recitation with AI<br>This may take up to a minute';
                    }
                }
            }

            var button = document.getElementById('submitBtn');
            if (button) {
                button.disabled = true;
                button.style.opacity = '0.6';
                button.style.cursor = 'not-allowed';
            }
        });
    }

    /* ---------------------------------------------------------------- */
    /* Boot                                                              */
    /* ---------------------------------------------------------------- */

    window.startRecording = startRecording;
    window.stopRecording = stopRecording;
    window.deleteRecording = deleteRecording;
    window.resetForRerecord = resetForRerecord;
    window.showRecordingInterface = showRecordingInterface;
    window.showUploadInterface = showUploadInterface;
    window.showFileName = showFileName;

    wireForm();
})();
