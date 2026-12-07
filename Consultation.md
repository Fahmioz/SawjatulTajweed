# FYP Consultation Notes — SawtulTajweed

## 1. Questions you should ask your lecturer

### Confirm scope and expected FYP output
1. **Is the intended FYP to check recitation accuracy only, full Tajweed correctness, memorization, teacher grading, or all of these?**
2. **Which Tajweed rules are in scope?** Currently only **Madd, Idgham Bila Ghunnah, Idgham Bi Ghunnah** are explicitly scored. Quranic Tajweed colouring can display other marks, but they are not all analyzed.
3. **What accuracy definition is expected:** letter accuracy, word accuracy, rule accuracy, phoneme accuracy, pronunciation similarity, or overall Tajweed score?
4. **Should accuracy come only from voice recognition, or combine transcription + Tajweed acoustics + reference-audio similarity?**
5. **What score would my lecturer expect for a correctly recited verse with imperfect acoustic analysis?**
6. **Can my current decision to make `score` equal speech-recognition accuracy, while reporting Tajweed and reference scores separately, be accepted?**
7. **Is checking three selected verses/sessions enough, or do I need full Surah / full Quran evaluation?**
8. **What are my FYP deliverables:** report, code, architecture diagram, user manual, testing, evaluation, deployment, demo video, slides?
9. **Do I need to preserve the original project name “SawtulTajweed”, or is renaming it “SawtulTajweed” acceptable?**
10. **Is a teacher-review workflow mandatory, rather than fully automatic grading?**

### Verify AI/model selection
11. **Is a hybrid architecture acceptable:** local Quranic Whisper + external LLM for written feedback + classical acoustic analysis?
12. **Which Whisper model should I use:** `tarteel-ai/whisper-base-ar-quran`, Whisper Large, Quranic Whisper, or another Arabic ASR model?
13. **Is local Whisper chosen because of privacy/cost, or should everything use a hosted API?**
14. **Is Google Gemini acceptable for AI feedback, or should I use OpenAI, a local LLM, or no LLM at all?**
15. **Can AI feedback merely explain deterministic results, rather than influence accuracy?** My current accuracy is deterministic; Gemini writes feedback.
16. **How should AI hallucination, incorrect Tajweed advice, falsely accused pronunciation, and invalid JSON responses be prevented?**
17. **What happens when Whisper is wrong even though the student recited correctly?** Can a teacher override, or is a better ASR model required?
18. **Should I use phoneme-level alignment or word-level alignment rather than whole-word matching?**
19. **Should diacritics, Quranic orthography, hamza forms, `ىٰ`, `أ`, `إ`, `آ`, `ٱ`, `۝`, and pause markers be normalized?**
20. **Which Quranic Tajweed source should be authoritative:** QuranCDN `text_uthmani_tajweed`, Quran.com, a scholar-reviewed dataset, or printed Mushaf annotations?
21. **Which reference reciter is appropriate?** Currently **Sheikh Mishary Alafasy**. Is his recitation a valid Tajweed reference?
22. **Can an audio-similarity score to one reciter wrongly punish a student’s valid differences in pace or recitation style?**
23. **Is browser speech recognition acceptable for memorization, or should memorization use the same Quranic Whisper pipeline?**

### Evaluation and testing
24. **What evaluation metrics should I report:** Word Error Rate, Character Error Rate, letter accuracy, word accuracy, precision/recall/F1 per Tajweed rule, exact match, phoneme error rate, mean absolute score error?
25. **Who should create ground truth?** Teacher, Quranic scholar, expert reciter, or dataset annotator?
26. **Can I record a small evaluation corpus with:** correct recitation, letter mistakes, missing words, extra words, wrong order, repeated words, Madd too short/long, Idgham errors, poor microphone, silence, noise, short/long verses?
27. **What split should I use for train/test validation?** Separate speakers, verses, recitations, and correctly vs. incorrectly recited samples.
28. **What would count as “pinpoint accuracy”:** correctly locating which word failed, which letter failed, which rule failed, and a reliable score?
29. **What confidence thresholds or abstention rules should apply when ASR is uncertain?**
30. **Do I need regression tests proving old correct behavior still works after changes?** My current repo has only starter tests.

### Architecture, scalability, privacy
31. **Should submissions run synchronously or on a queue worker?** Assignments are implemented with `dispatchSync`; production would need `dispatch`, a queue worker, retries, timeouts, and failed-job handling.
32. **What audio formats must be supported, and what maximum file size/duration is acceptable?**
33. **Should raw audio be retained, anonymized, encrypted, or deleted after analysis?**
34. **Are student voices/transcriptions sensitive personal data?** What retention/access/export/deletion requirements apply?
35. **Is public `storage/app/public` appropriate, or must uploaded recitations use private storage with authorization?**
36. **Which recordings can teachers/admins access?** What role checks are required on every route?
37. **Can external APIs receive student audio/transcription?** If using Gemini, what provider privacy terms apply? Local Whisper avoids sending audio to Whisper API, but transcription + expected verse + scores are sent to Gemini for feedback.
38. **Are logs containing transcription, expected text, audio paths, and error details acceptable?** What must be removed from production logs?
39. **What hardware is required for local Whisper + PyTorch + FFmpeg on shared hosting or a school server?**
40. **What happens under concurrent students?** CPU inference, memory, queue workers, rate limits, database locks, temporary files.
41. **What deployment environment is expected:** XAMPP, cPanel, Windows Server, Linux, Docker, cloud? Current development is Windows XAMPP with PHP 8.2, MySQL/MariaDB, Python, FFmpeg.
42. **How should API keys, `.env`, model caches, FFmpeg, PYTHON_PATH, storage links, backups, and migrations be managed?**
43. **What fallback should users see when Whisper, FFmpeg, Gemini, QuranCDN, or reference audio fails?**
44. **What response time is acceptable?** A practice analysis currently takes roughly **20–40 seconds**.

---

# 2. Current code explanation

## Overall project

**SawtulTajweed** (original source calls the project **SawtulTajweed**) is a **Laravel 11 / PHP 8.2** web application for Quranic Tajweed learning.

### Roles
- **Student:** `role_id = 2`
- **Teacher:** `role_id = 3`
- Laravel authentication; optional Google OAuth through **Laravel Socialite**
- Student classes, assignments, recitation practice, memorization, progress, materials
- Teacher classrooms, assignments, submissions, grading, materials, student management
- Shared `role` + `users`; `students` / `teachers` role-specific profiles
- Optional **Telegram bot** through `longman/telegram-bot`

### Frontend
- Blade templates
- Vite build
- Bootstrap + Tailwind/Sass components in shared dependencies
- Plain JavaScript for practice recording, memorization, modals, page loader, forms
- **GSAP + ScrollTrigger only on the redesigned public landing page**
- Redesigned `layouts.student` + `public/css/student-portal.css`
- Conditional shared teacher/student views; teacher layout remains separate

### Core locations
| Area | Main files |
|---|---|
| Routes | `routes/web.php`, `routes/auth.php` |
| Student practice | `app/Http/Controllers/StudentController.php`, `resources/views/practice/index.blade.php` |
| Assignment submission | `StudentController::submitAssignment`, `StudentController::storeSubmission`, `resources/views/assignment/submit.blade.php` |
| Asynchronous-style processing job | `app/Jobs/ProcessSubmissionAudio.php` (called synchronously) |
| AI analyzer | `python/tajweed_analyzer.py` |
| Memorization | `resources/views/students/memorization*.blade.php`, `python/memorization_checker.py`, `MemorizationStatus` |
| Classrooms | `app/Http/Controllers/ClassroomController.php`, `resources/views/classroom/*` |
| Assignments | `app/Http/Controllers/AssignmentController.php`, `resources/views/assignment/*` |
| Teacher grading | `app/Http/Controllers/TeacherController.php`, `resources/views/teachers/*`, `TeacherAiReview` |
| Materials | `app/Http/Controllers/MaterialController.php`, `resources/views/materials/*`, `Material`, `MaterialItem` |
| Progress | `StudentController::progress`, `resources/views/students/progress.blade.php`, `TajweedErrorLog`, `PracticeSession`, `Score` |
| Public landing | `resources/views/welcome.blade.php`, `resources/js/landing.js`, `public/css/page-loader.css` etc. |

---

# 3. Main flows

## A. Practice Verse flow

1. User opens `GET /student/practice`.
2. Browser calls `GET /student/practice/verse`.
3. `StudentController::practiceVerse` chooses or receives a surah number and gets a random verse.
4. Quran content comes from **QuranCDN**:
   - `GET https://api.qurancdn.com/api/qdc/chapters/{surah}`
   - `GET https://api.qurancdn.com/api/qdc/verses/by_chapter/{surah}`
   - fields: `text_uthmani`, `text_uthmani_tajweed`
   - translation source: `131`
5. Page receives:
   - `surahNumber`, `surahNameArabic`, `surahNameEnglish`
   - `ayahNumber`
   - `textPlain`, `textTajweed`
   - optional `translation`
   - reference MP3: `https://verses.quran.com/Alafasy/mp3/{surah}{ayah}.mp3`
6. Browser displays Quranic Tajweed-coloured HTML and lets the user listen to **Sheikh Mishary Alafasy**.
7. Browser records recitation using **`MediaRecorder`**, usually `audio/webm;codecs=opus`, with echo cancellation/noise suppression.
8. User can record again, delete, analyze, close results, and **Check result** to reopen.
9. Browser sends `POST /student/practice/submit`:
   - `audio_file` or base64 `recorded_audio`
   - `surah_number`
   - `ayah_number`
   - `expected_text`
   - `tajweed_text`
   - optional `reference_audio_url`
   - CSRF token
10. Practice validation includes `audio_file max:10MB`, `recorded_audio`, verse fields, expected text.
11. Audio is saved under `storage/app/public/practice_recordings`.
12. Reference audio may be downloaded.
13. PHP starts Python.

---

## B. Python Tajweed analysis

Laravel uses **`proc_open`**, not `exec`, to launch:

```text
{PYTHON_PATH} python/tajweed_analyzer.py
    {audio_file}
    {expected_text}
    [--reference={reference_audio}]
    [--tajweed={tajweed_html}]
```

Environment passed includes `OPENAI_API_KEY`, `OPENAI_BASE_URL`, `OPENAI_MODEL`, `FFMPEG_PATH`, etc.

### Audio preparation
- `.webm` is converted to `.wav` using **FFmpeg**
- `librosa.load(..., sr=16000)`
- silent/too-short detection uses RMS + duration
- reference audio is loaded at 16 kHz
- source audio and reference are converted/aligned as far as supported

### Speech recognition
**Local Quranic ASR:** `tarteel-ai/whisper-base-ar-quran`

Implementation:
- **Transformers** `WhisperProcessor`
- **Transformers** `WhisperForConditionalGeneration`
- **PyTorch**, CPU/GPU where available
- `num_beams=3`, no sampling
- language `ar`, task `transcribe`
- long recordings are chunked (~28 seconds)
- `skip_special_tokens`, cleanup of leftover `<|...|>`
- first use downloads/caches ~290 MB model

Fallback transcription path:
```text
OpenAI Whisper API: whisper-1, language=ar
```
but it is used only when a key exists, local transcription did not return text, **and no custom `OPENAI_BASE_URL` is configured**. With `OPENAI_BASE_URL` pointing to Gemini, this fallback is intentionally skipped.

### Tajweed-rule analysis
Implemented rules:
1. **Madd / elongation** — acoustic duration/pitch checks against Quranic Madd markup; total/correct occurrences + issues
2. **Idgham Bila Ghunnah** — formant/articulation checks for merging without nasalization (ر/ل contexts)
3. **Idgham Bi Ghunnah** — checks merging with nasalization (و/م/ن/ي contexts)
4. **Rule applicability** — detects whether a rule occurs in expected verse; verifies occurrences against transcription
5. **Quranic orthography detection** — e.g. Muqattaat, ayah boundaries, pauses

Supporting libraries:
- NumPy, SciPy
- Librosa + soundfile
- PyDub
- Parselmouth/Praat when available
- python-speech-features
- arabic-reshaper
- FastDTW
- FFmpeg

### Reference comparison
When reference audio exists, `compare_with_reference()` can report:
- MFCC + DTW similarity
- pitch similarity
- tempo/rhythm
- overall/pitch/tempo fields
- fallback basic MFCC similarity
Failure returns `has_reference: true` plus an `error`, without invalidating transcription.

---

# 4. Accuracy calculation

## Text normalization
`normalize_arabic_for_accuracy()` removes:
- diacritics / Quranic annotation marks
- tatweel
- HTML/Quranic markup
- ayah markers / pause markers
- `۝`

It normalizes:
- `أ إ آ ٱ` → `ا`
- `ى` → `ا`
- `ىٰ`, `يٰ`, and related rendered alif forms → spoken/ASR `ا`
- other Arabic rendering variants used by Quranic orthography
- spaces and case-irrelevant content

## Word/phrase matching
`calculate_word_accuracy(transcription, expected)` uses order-aware `SequenceMatcher`.

It compares:
- expected vs recognized word sequences
- normalized character sequences
- compact character comparison tolerant of split/merged words
- exact in-order recall

Penalties:
- wrong letter / replacement
- missing word
- extra word
- repeated word
- wrong order
- incomplete recitation

## Current returned accuracy
```text
recitation_accuracy =
    0.60 × word_ratio
  + 0.25 × character_ratio
  + 0.15 × exact_in_order_recall
```

```text
overall_score.score = recitation_accuracy
```

Separately returned:
- `word_accuracy`
- `recitation_accuracy` / `pronunciation_accuracy`
- `tajweed_rules_score`
- `reference_similarity`
- per-rule Madd / Idgham scores
- `weighted_score` (auxiliary 80% recitation + 15% Tajweed + 5% reference when available)
- `transcription_based`
- grade + feedback

**Important clarification:** `weighted_score` exists but is **not** the main displayed accuracy. The main `score` is pinpointed on speech recognition; Tajweed and reference measurements remain separate.

---

# 5. AI feedback — what AI is used

## ASR AI
```text
tarteel-ai/whisper-base-ar-quran
```
Local Quranic Whisper. Separate optional OpenAI `whisper-1` path exists in code.

## LLM feedback
The app uses Laravel `proc_open` + Python **OpenAI-compatible SDK**.

Current `.env` configuration:
```text
OPENAI_BASE_URL=https://generativelanguage.googleapis.com/v1beta/openai/
OPENAI_MODEL=gemini-3.5-flash-lite
```
Therefore, currently, written AI feedback uses **Google Gemini’s OpenAI-compatible API**, **not hardcoded `gpt-4o`**. `OPENAI_API_KEY` stores the provider key.

Feedback request uses chat completions and asks for valid JSON only. It returns:
```json
{
  "summary": "...",
  "strengths": ["..."],
  "improvements": [
    { "issue": "...", "suggestion": "..." }
  ],
  "next_steps": "..."
}
```

It receives:
- expected Quranic verse
- actual transcription
- pronunciation / word accuracy
- reference comparison fields
- applicable and non-applicable Tajweed rules
- overall score

Constraints in the prompt include:
- base claims only on actual transcription + metrics
- don’t invent heard words
- don’t claim opening letters unless evidence
- correctly distinguish `أَلَمْ` vs Muqattaat `الٓمٓ`
- don’t mark non-present rules
- be honest, specific, constructive

If no key, API error, invalid output, or provider `503`, **`generate_fallback_feedback`** provides deterministic feedback. The site reports “Advanced AI feedback unavailable” but still returns acoustic/recognition analysis. A temporary Gemini `503` was observed; retrying can restore AI feedback.

## Memorization recognition
The current memorization session uses **browser `SpeechRecognition` / `webkitSpeechRecognition`**, `recognition.lang='ar-SA'`. It checks recited words in order, highlights progress/errors; it is **not** calling Tarteel Whisper or Gemini scoring.

A separate `POST /student/memorization/transcribe` controller exists, currently calling **hardcoded OpenAI `whisper-1` at `api.openai.com`, not `OPENAI_BASE_URL`**. It should not be confused with `OPENAI_MODEL`. It needs a genuine OpenAI key if used; it is not used by the inspected memorization session. With a Gemini key it would fail.

---

# 6. Assignment flow

1. Teacher creates classroom with access code.
2. Student joins with access code.
3. Teacher creates assignment for surah + verse range + marks + instructions/materials + rules.
4. `AssignmentController` fetches expected recitation + Tajweed HTML + reference audio from QuranCDN/Quran sources.
5. Student chooses an assignment from enrolled classroom.
6. `submitAssignment` verifies enrollment, retrieves verses, constructs `assignment.submit`.
7. Student uploads audio or records; one submission per assignment/student is updated.
8. `storeSubmission` checks student + classroom membership.
9. Audio uploads go to `storage/app/public/submissions`.
10. `ProcessSubmissionAudio::dispatchSync($submission->id)`.
11. Expected text prefers freshly fetched Quran text; stored expected recitation is fallback.
12. Same Python analyzer runs.
13. Full JSON is saved in `AssignmentSubmission.tajweed_analysis`.
14. `transcription` is saved from Whisper.
15. Per-rule errors go to `tajweed_error_logs`.
16. `Score::updateOrCreate(...)` uses:
```php
score = round((overall_score.score / 100) * assignment.total_marks)
```
17. Feedback uses Gemini summary + improvements + next steps if available, otherwise deterministic feedback.
18. Status becomes `pending_review`; teacher can review/finalize and override; analysis failure leaves `submitted` or existing state for manual grading.
19. `QUEUE_CONNECTION=database` exists, but currently **assignment calls `dispatchSync`; no separate worker is required for this path**.

---

# 7. Database

MySQL/MariaDB `tajtrainer`, PHP Laravel migrations.

Important tables:
- `users`, `role`, `students`, `teachers`
- `classrooms`, `enrollment`
- `assignments`, `assignment_submissions`, `scores`, `teacher_ai_reviews`
- `materials`, `material_items`
- `practice_sessions`, `tajweed_error_logs`, `memorization_statuses`
- `sessions`, `cache`, `jobs`
- `telegram_users`

Audio storage:
```text
storage/app/public/practice_recordings
storage/app/public/submissions
```
Reference audio can live under public storage or external URLs.

---

# 8. Good demo sequence for your lecturer

1. Show public **SawtulTajweed** landing + GSAP scroll sections + mobile responsiveness.
2. Student login.
3. **My Classes** enroll with teacher access code.
4. **Practice Verse** full-row horizontal verse + horizontal + centered Arabic.
5. Reference audio + recitation controls.
6. Record correctly and incorrectly recited versions.
7. **Analyze with AI**, explain **20–40s local inference**, **Analyzing overlay**, **Slow/still-loading loader**.
8. Results modal: accuracy, transcription, details, strengths, improvements, next steps.
9. **Check result**, close/reopen, mobile/tablet/PC.
10. **Progress** metrics + recurring errors + focus areas.
11. **Memorization** choose surah, read ayahs, mark progress; start session + verify word-by-word.
12. **Materials** search/filter/material views.
13. Teacher login: classes/access code, assignments, reference verses/materials, review submission + Gemini feedback, **pending_review → graded**, manual override.
14. Show test accounts only in local demo.

---

# 9. Honest current limitations

- Full Tajweed correctness is **not** comprehensive; only selected rules are scored.
- Quranic letter correctness depends on Whisper transcription quality; a confidently mis-transcribed letter can reduce accuracy even if pronunciation was correct.
- **No calibration against a scholar-labelled error corpus** is present.
- No full phoneme/letter alignment or word-level error localization beyond which words/letters mismatch.
- Reference similarity is **not identical to Tajweed correctness**, and it can punish valid recitation differences.
- Local Whisper + PyTorch + PHP process startup per analysis is slower; concurrency needs testing.
- QuranCDN/reference-audio/network failures can reduce functionality.
- Gemini feedback can fail/hallucinate; teacher review exists.
- External Gemini sends analysis context to provider; data privacy needs lecturer/organizational confirmation.
- No automatic audio cleanup/retention policy is implemented.
- No real automated test suite beyond Laravel starter tests.
- Practice recording size default 10MB; long recordings require chunking/format checks.
- Current display rename does not imply changing underlying database/project namespaces.

**Recommended consultation focus:** have your lecturer confirm the intended Tajweed scope, evaluation method, scoring formula, scholarly correctness, privacy, testing plan, and whether synchronous local inference is acceptable for your FYP.
