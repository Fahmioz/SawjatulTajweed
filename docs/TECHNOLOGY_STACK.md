# SawtulTajweed — Technology Stack

> Historical sections may describe the retired Python Tajweed analyzer.
> Current recitation practice feedback uses Quran Lab TajweedFormer in the
> learner's browser and is not a teacher grade.

## Project summary
SawtulTajweed (original source name **TajTrainer**) is a **Laravel 11 + Python** Quranic Tajweed learning platform with recitation analysis, memorization, classrooms, assignments, teacher review, materials, progress tracking, and AI-generated feedback.

## Backend
- **Laravel** `11.46.2`
- **PHP** `^8.2`; currently tested with **8.2.12**
- **Composer**
- **MySQL / MariaDB**; currently tested with XAMPP **MariaDB 10.4** and database `tajtrainer`
- **Laravel database-backed** `sessions`, `cache`, `jobs`, plus `QUEUE_CONNECTION=database`
- **Laravel Socialite** — optional Google OAuth
- **Longman Telegram Bot** — optional integration
- **OpenAI PHP-style usage through Laravel HTTP calls** for selected teacher/material AI features; recitation analysis uses Python OpenAI SDK

## Frontend
- **Blade** templates
- **Vite** `^5`
- **Vanilla JavaScript** for practice, memorization, forms, result modal, shared page loader
- **GSAP + ScrollTrigger** on public landing scroll sections
- **Bootstrap** + **Tailwind CSS** + **Sass** + Vue available in the project, but reconstructed student pages use custom professional CSS rather than legacy page-level styling
- **Font Awesome**, **Space Grotesk**, **Inter**, **Amiri**, **Reem Kufi Fun**, **El Messiri**, **DM Sans**, **Plus Jakarta Sans**

## Python recitation analysis
- **Python**; currently tested with **3.14.3** in development, although production can use a supported stable version with compatible dependencies
- **PyTorch**
- **Transformers**
- **`tarteel-ai/whisper-base-ar-quran`** — local Quranic Arabic Whisper transcription
- **16 kHz mono audio**, **28-second chunks**, Arabic transcribe mode
- **FFmpeg** `9.0.2` — audio conversion
- **Librosa**, **soundfile**, **PyDub**, **NumPy**, **SciPy**
- **FastDTW** — optional dynamic-time-warping reference comparison
- **Parselmouth / Praat** — optional phonetic analysis
- **python-speech-features**, **arabic-reshaper**
- **`python/requirements.txt`** plus `PYTHON_PATH` and `FFMPEG_PATH`

### Analyzed recitation rules
- **Madd / elongation**
- **Idgham Bila Ghunnah**
- **Idgham Bi Ghunnah**
- Word / character accuracy based on **Quranic orthography-normalized, order-aware transcription matching**
- Reference-audio comparison where reference exists and analysis succeeds

## AI feedback
Currently configured **OpenAI-compatible Google Gemini**:
```env
OPENAI_BASE_URL=https://generativelanguage.googleapis.com/v1beta/openai/
OPENAI_MODEL=gemini-3.5-flash-lite
```
Secrets are stored in `.env`, including `OPENAI_API_KEY`. The same env names can point to another **OpenAI-compatible provider/model**.

Feedback output: `summary`, `strengths`, `improvements`, `next_steps`; optional per-rule explanations. Failure produces deterministic fallback, not necessarily failed recitation scoring. **No LLM is currently required for accuracy scoring.**

## Quranic content + audio
- **QuranCDN** — `api.qurancdn.com/api/qdc`, `text_uthmani`, `text_uthmani_tajweed`, translations, chapters
- **Quran reference audio** — `verses.quran.com/Alafasy/mp3`; **Sheikh Mishary Alafasy**
- Browser **MediaRecorder** — WebM/Opus where supported; uploads may include other FFmpeg-supported audio/video formats
- **Tavily** — optional learning-material search
- QuranCDN external API reliability is a deployment consideration

## Database / storage
Important tables:
- `users`, `role`, `students`, `teachers`
- `classrooms`, `enrollment`
- `assignments`, `assignment_submissions`, `scores`, `teacher_ai_reviews`
- `materials`, `material_items`
- `practice_sessions`, `tajweed_error_logs`, `memorization_statuses`
- `telegram_users`
- `sessions`, `cache`, `jobs`

Audio/reference storage:
- `storage/app/public/practice_recordings`
- `storage/app/public/submissions`
- `storage/app/public/references` where used
- public disk + `php artisan storage:link`

## Development / deployment
Current development: **Windows + XAMPP**, PHP `artisan serve`, Vite, Git, Node/NPM. Production candidates include Linux/Windows web server + PHP-FPM + Nginx/Apache + MySQL + FFmpeg + Python virtualenv + queued worker + persistent local model cache + HTTPS.

Run `php artisan migrate`, `php artisan storage:link`, `npm run build`, install PHP/Python/FFmpeg dependencies, configure `.env`, and run `php artisan serve` + `npm run dev` locally.
