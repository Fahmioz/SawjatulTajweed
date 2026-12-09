============================================================
SawtulTajweed - README
============================================================

SawtulTajweed is a Quran Tajweed learning platform. Students record
their recitation and can receive preliminary TajweedFormer V4 practice
signals in the browser. Teachers create classes/assignments and provide
the authoritative assignment grade.

Stack:
  - Backend  : Laravel 11 (PHP >= 8.2), MySQL
  - Frontend : Blade + Tailwind/Bootstrap, Vite
  - Recitation : Quran Lab TajweedFormer Web SDK 4.1.0; results are
                 unverified practice signals, never a score or grade
  - AI         : OpenAI remains available for unrelated material and
                 memorization features
  - Auth     : Email/password + Google OAuth

============================================================
1) HOW TO USE
============================================================

Two roles (users table, role_id):
  - Student  : role_id = 2
  - Teacher  : role_id = 3

Login / register: click Login / Register in the top-right (modals
on the landing page). Choose your role when registering.

TEACHER
  - Dashboard (/home): stats + Grading Queue (pending review submissions).
  - My Classes -> create a classroom (shows an Access Code for students).
  - New Assignment: pick Surah + verse range; the expected recitation
    and reference audio are fetched automatically from QuranCDN.
  - My Students: list enrolled students, view their submissions, grade.
  - Grade a submission: teacher/submission/{id}/grade (teacher-assigned
    score and feedback).

STUDENT
  - Dashboard (/home): classes, pending/completed assignments, avg score.
  - My Classes: join with the teacher's Access Code.
  - Assignments: record/upload your recitation; single-ayah recordings
    may receive preliminary Quran Lab feedback.
  - Practice (/student/practice): free recitation practice with
    preliminary, unverified Quran Lab signals.
  - Memorization (/student/memorization): pick a Surah and recite
    ayah-by-ayah; the system checks each word in real time.
  - Progress (/student/progress): practice and submission counts plus
    teacher-assigned grades. Unverified Tajweed signals are not aggregated.

============================================================
2) SETUP (LOCAL)
============================================================

Requirements: PHP 8.2+, Composer, Node.js, MySQL.

1. Clone the repo and install dependencies:
     composer install
     npm install

   Configure `VITE_QURANLAB_KEY` in an ignored environment file with the
   app's allowed-origin Quran Lab key. The SDK runs in the learner's
   browser and requires model-host availability. Recording sharing is
   handled by the SDK's consent flow.

2. Copy the environment file and generate an app key:
     copy .env.example .env
     php artisan key:generate

3. Set your database in .env:
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=tajtrainer
     DB_USERNAME=root
     DB_PASSWORD=

4. Run migrations and create the storage link:
     php artisan migrate
     php artisan storage:link

5. Build frontend assets:
     npm run build        (or: npm run dev)

6. Start the local server:
     php artisan serve

7. Open http://127.0.0.1:8000

Tajweed feedback is only available for supported, safely scoped takes.
Multi-ayah recordings are not judged as one ayah. Model calibration checks
are marked unverified, so the output is not a grade or proof of correctness.

To verify the integration, open the practice page or a voice assignment and
wait for the Quran Lab status to say it is ready. Record one ayah, stop, and
confirm that the page shows the heard text plus a preliminary check (or a clear
no-signal result). A multi-ayah recording should show heard-only feedback. A
model-host or origin error means the check is unavailable; the recording can
still be saved and submitted.

============================================================
3) LINK THE SYSTEM (ENV CONFIGURATION)
============================================================

Edit .env with the following:

  - APP_URL
    Public URL, e.g. https://yourdomain.com

  - Database
    DB_DATABASE / DB_USERNAME / DB_PASSWORD (see Setup)

  - OPENAI_API_KEY
    Used by unrelated material and memorization features.

  - GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET / GOOGLE_REDIRECT_URI
    Google OAuth for "Login with Google". Set up an OAuth app in
    Google Cloud Console. Redirect URI:
      {APP_URL}/auth/google/callback

  - TELEGRAM_BOT_TOKEN / TELEGRAM_BOT_USERNAME
    Optional Telegram bot integration.

Queue / scheduler: set QUEUE_CONNECTION=database where required by other
application features.

============================================================
4) PROTOTYPE (FEATURES)
============================================================

  - Landing page with Login/Register modals
  - Teacher: classrooms, access codes, assignments, materials,
    student management, teacher-assigned submission grades
  - Student: enroll by access code, submit voice recordings,
    practice page, memorization tracker (per-word checking),
    practice history and teacher-grade progress
  - Quran Lab practice signals, explicitly labeled unverified and
    separate from teacher grades
  - Google login with automatic profile picture

============================================================
5) DATABASE
============================================================

MySQL database "tajtrainer" (see DB_* in .env).

Main tables:
  users                - login accounts (role_id: 2 student, 3 teacher)
  students             - student profile (id = users.id)
  teachers             - teacher profile (id = users.id)
  classrooms           - classes (teacher_id, access_code)
  enrollment           - student <-> classroom pivot
  assignments          - surah, start/end verse, due date, marks,
                         expected_recitation, reference_audio_url
  assignment_submissions - student submission, audio file,
                         transcription, tajweed_analysis (JSON), status
                         (submitted / pending_review / graded)
  scores               - final score + feedback per submission
  practice_sessions    - practice attempts (accuracy_score)
  tajweed_error_logs   - per-rule errors/correct entries
                         (practice_session_id / assignment_submission_id)
  materials, material_items - reference materials
  memorization_status  - surah/ayah memorization progress

Run migrations:  php artisan migrate

============================================================
6) RAW DATA
============================================================

Quran verses are fetched live from the QuranCDN API:
  https://api.qurancdn.com/api/qdc/...
  - text_uthmani (clean) and text_uthmani_tajweed (colored rules)
  - reference audio: https://verses.quran.com/Alafasy/mp3/{surah}{ayah}.mp3

Expected recitation + reference audio are stored on the assignment at
creation time (expected_recitation column, references/ storage dir).

User uploads / recordings are stored under:
  storage/app/public/submissions/...
Profile pictures: storage/app/public/profile_pictures/...

Tajweed judgments are not inferred by comparing decoded text with the
expected ayah. The browser integration uses only the documented Quran Lab
engine, and displays its current unverified checks as practice signals.
Teacher grades remain separate.

============================================================
DONE - SawtulTajweed
============================================================
