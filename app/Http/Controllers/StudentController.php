<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Classroom;
use App\Models\PracticeSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class StudentController extends Controller
{
    public function index()
    {
        $student = Student::with(['classrooms.teacher', 'classrooms.assignments', 'scores', 'user', 'submissions'])
            ->findOrFail(Auth::id());
        
        // Calculate statistics
        $enrolledClassesCount = $student->classrooms->count();
        
        // Get all assignments from enrolled classes
        $allAssignmentIds = $student->classrooms->flatMap->assignments->pluck('assignment_id')->unique();
        $totalAssignments = $allAssignmentIds->count();
        
        // Count completed/submitted assignments (from current enrolled classes only)
        $submittedAssignmentIds = $student->submissions->pluck('assignment_id')->unique();
        $completedAssignments = $submittedAssignmentIds->intersect($allAssignmentIds)->count();
        
        // Calculate pending assignments
        $pendingAssignments = max(0, $totalAssignments - $completedAssignments);
        
        // Only teacher-graded submissions count toward the average. AI practice
        // checks live inside tajweed_analysis and must not look like grades.
        $gradedAssignmentIds = $student->submissions
            ->filter(function ($submission) {
                return ($submission->status ?? '') === 'graded';
            })
            ->pluck('assignment_id')
            ->unique();

        $averageScore = $student->scores()
            ->whereIn('assignment_id', $allAssignmentIds)
            ->whereIn('assignment_id', $gradedAssignmentIds->all())
            ->avg('score') ?? 0;

        return view('students.index', compact('student', 'enrolledClassesCount', 'completedAssignments', 'averageScore', 'pendingAssignments', 'gradedAssignmentIds'));
    }

    public function profile()
    {
        $user = Auth::user();
        $student = $user->student;

        return view('students.profile', compact('user', 'student'));
    }

    public function classes()
    {
        try {
            \Log::info('Student classes page accessed by user: ' . Auth::id());
            
            $student = Student::with(['classrooms.teacher', 'classrooms.assignments'])
                ->findOrFail(Auth::id());
            
            \Log::info('Student found: ' . $student->id . ', Classes count: ' . $student->classrooms->count());
            
            return view('classroom.index', compact('student'));
        } catch (\Exception $e) {
            \Log::error('Error loading student classes page: ' . $e->getMessage());
            \Log::error('Student ID: ' . Auth::id());
            \Log::error('File: ' . $e->getFile() . ' Line: ' . $e->getLine());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return redirect()->route('home')
                ->withErrors(['error' => 'Unable to load classes: ' . $e->getMessage()]);
        }
    }

    public function enrollClass(Request $request)
    {
        try {
            $validated = $request->validate([
                'access_code' => 'required|string|exists:classrooms,access_code',
            ]);

            $classroom = Classroom::where('access_code', $validated['access_code'])->firstOrFail();
            $student = Student::findOrFail(Auth::id());

            if ($student->classrooms()->where('class_id', $classroom->id)->exists()) {
                return back()->with('error', 'You are already enrolled in this class!');
            }

            $student->classrooms()->attach($classroom->id, [
                'date_joined' => now()->toDateString()
            ]);

            return back()->with('success', 'Successfully enrolled in ' . $classroom->class_name . '!');
        } catch (\Exception $e) {
            \Log::error('Error enrolling in class: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to enroll in class. Please try again.']);
        }
    }

    public function materials()
    {
        try {
            $materials = \App\Models\Material::orderBy('created_at', 'desc')->paginate(12);
            $baseQuery = \App\Models\Material::query();
            $categoryCounts = [
                'all' => (clone $baseQuery)->count(),
                'Madd Rules' => (clone $baseQuery)->where('category', 'Madd Rules')->count(),
                'Idgham Billa Ghunnah' => (clone $baseQuery)->where('category', 'Idgham Billa Ghunnah')->count(),
                'Idgham Bi Ghunnah' => (clone $baseQuery)->where('category', 'Idgham Bi Ghunnah')->count(),
                'Others' => (clone $baseQuery)->where('category', 'Others')->count(),
            ];
            return view('materials.index', compact('materials', 'categoryCounts'));
        } catch (\Exception $e) {
            \Log::error('Error loading materials: ' . $e->getMessage());
            return redirect()->route('home')
                ->withErrors(['error' => 'Unable to load materials. Please try again.']);
        }
    }

    public function showMaterial($id)
    {
        try {
            $material = \App\Models\Material::findOrFail($id);
            $from = request()->query('from');
            $classId = request()->query('class');
            $assignmentId = request()->query('assignment');
            return view('materials.show', compact('material', 'from', 'classId', 'assignmentId'));
        } catch (\Exception $e) {
            \Log::error('Error loading material: ' . $e->getMessage());
            return redirect()->route('student.materials')
                ->withErrors(['error' => 'Material not found.']);
        }
    }

    public function submitAssignment($assignmentId)
    {
        try {
            \Log::info('=== Loading Assignment Submission Page ===');
            \Log::info('Assignment ID: ' . $assignmentId);
            \Log::info('Student ID: ' . Auth::id());
            
            $assignment = \App\Models\Assignment::with('material.items', 'classroom')->findOrFail($assignmentId);
            \Log::info('Assignment loaded: ' . $assignment->surah . ' verses ' . $assignment->start_verse . '-' . ($assignment->end_verse ?? $assignment->start_verse));
            \Log::info('Tajweed rules: ' . json_encode($assignment->tajweed_rules));

            $submission = \App\Models\AssignmentSubmission::where('assignment_id', $assignmentId)
                ->where('student_id', Auth::id())
                ->first();
            
            $student = Student::find(Auth::id());
            if (!$student || !$student->classrooms()->where('class_id', $assignment->class_id)->exists()) {
                \Log::warning('Student not enrolled in class or student not found');
                abort(403, 'You are not enrolled in this class.');
            }
            
            $surahNumber = $assignment->surah_number ?: ($assignment->surah ? $this->getSurahNumber($assignment->surah) : null);

            // Fetch the actual verses if surah is assigned
            $verses = null;
            if ($assignment->surah && $assignment->start_verse) {
                try {
                    \Log::info('Fetching Quran verses...');
                    $verseData = $this->fetchQuranVerseRange(
                        $assignment->surah, 
                        $assignment->start_verse, 
                        $assignment->end_verse ?? $assignment->start_verse
                    );

                    if (!empty($verseData['arabic_html']) || !empty($verseData['arabic_plain'])) {
                        $verses = $verseData;
                        \Log::info('Verses fetched successfully: ' . substr($verseData['arabic_plain'], 0, 100));
                    } elseif (!empty($assignment->expected_recitation)) {
                        // Fallback to assignment snapshot to avoid showing an incorrect chapter.
                        $verses = [
                            'arabic_html' => (string) $assignment->expected_recitation,
                            'arabic_plain' => trim(strip_tags((string) $assignment->expected_recitation)),
                            'translation' => '',
                            'audio_urls' => [],
                        ];
                        \Log::warning('Using expected_recitation fallback because verse API returned empty data');
                    } else {
                        \Log::warning('No verses returned for assigned range');
                    }
                } catch (\Exception $e) {
                    \Log::error('Failed to fetch Quran verses: ' . $e->getMessage());
                    \Log::error('Stack trace: ' . $e->getTraceAsString());
                    // Continue without verses - don't block the page
                }
            }
            
            $editingClosed = $submission && $this->submissionEditingClosed($assignment);

            \Log::info('Returning view with assignment data');
            return view('assignment.submit', compact('assignment', 'verses', 'submission', 'surahNumber', 'editingClosed'));
            
        } catch (\Exception $e) {
            \Log::error('Error loading assignment submission page: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return back()->withErrors(['error' => 'Failed to load assignment: ' . $e->getMessage()]);
        }
    }

    public function storeSubmission(Request $request, $assignmentId)
    {
        set_time_limit(600); // Increase time limit to 10 minutes for audio processing

        \Log::info('=== Assignment Submission Started ===');
        \Log::info('Assignment ID: ' . $assignmentId);
        \Log::info('Student ID: ' . Auth::id());
        \Log::info('Request method: ' . $request->method());
        \Log::info('Content type: ' . $request->header('Content-Type'));
        \Log::info('Has recorded_audio: ' . ($request->has('recorded_audio') ? 'Yes' : 'No'));
        \Log::info('Has audio_file: ' . ($request->hasFile('audio_file') ? 'Yes' : 'No'));
        \Log::info('Has transcription: ' . ($request->has('transcription') ? 'Yes' : 'No'));
        \Log::info('All request keys: ' . implode(', ', array_keys($request->all())));

        if ($request->hasFile('audio_file')) {
            $file = $request->file('audio_file');
            \Log::info('Upload file details:');
            \Log::info('  - Name: ' . $file->getClientOriginalName());
            \Log::info('  - Size: ' . $file->getSize() . ' bytes');
            \Log::info('  - MIME: ' . $file->getMimeType());
            \Log::info('  - Extension: ' . $file->getClientOriginalExtension());
            \Log::info('  - Is Valid: ' . ($file->isValid() ? 'Yes' : 'No'));
            \Log::info('  - Error: ' . $file->getError());
        }

        if ($request->has('transcription')) {
            \Log::info('Transcription content: ' . substr($request->transcription, 0, 200));
        }

        try {
            $assignment = \App\Models\Assignment::findOrFail($assignmentId);

            $student = Student::find(Auth::id());
            if (!$student) {
                \Log::error('Student not found: ' . Auth::id());
                return back()->withErrors(['error' => 'Student account not found. Please contact administrator.'])->withInput();
            }

            if (!$student->classrooms()->where('class_id', $assignment->class_id)->exists()) {
                \Log::error('Student not enrolled in classroom: ' . $assignment->class_id);
                return back()->withErrors(['error' => 'You are not enrolled in this class.'])->withInput();
            }

            try {
                $validated = $request->validate([
                    'text_submission' => 'nullable|string',
                    'transcription' => 'nullable|string|max:20000',
                    'recorded_audio' => 'nullable|string',
                    // Multi-verse assignment reports are larger than single-verse ones.
                    'quranlab_analysis' => 'nullable|json|max:1048576',
                ]);

                if ($request->hasFile('audio_file')) {
                    $file = $request->file('audio_file');
                    $mimeType = $file->getMimeType();
                    $size = $file->getSize();

                    \Log::info('Validating uploaded file:');
                    \Log::info('  MIME type: ' . $mimeType);
                    \Log::info('  Size: ' . $size . ' bytes (' . round($size / 1024 / 1024, 2) . ' MB)');

                    if (!str_starts_with($mimeType, 'audio/') && !str_starts_with($mimeType, 'video/')) {
                        \Log::error('Invalid file type: ' . $mimeType);
                        return back()->withErrors([
                            'audio_file' => 'The audio file must be an audio or video file (MP3, WAV, M4A, OGG, WEBM, MP4, etc.). Detected type: ' . $mimeType
                        ])->withInput();
                    }

                    if ($size > 10485760) {
                        \Log::error('File too large: ' . $size . ' bytes');
                        return back()->withErrors([
                            'audio_file' => 'The audio file must not be larger than 10MB. Your file is ' . round($size / 1024 / 1024, 2) . ' MB.'
                        ])->withInput();
                    }

                    \Log::info('[OK] File validation passed');
                }

                \Log::info('[OK] All validation passed');
            } catch (\Illuminate\Validation\ValidationException $e) {
                \Log::error('Validation failed: ' . json_encode($e->errors()));
                return back()->withErrors($e->errors())->withInput();
            }
        } catch (\Exception $e) {
            \Log::error('Assignment Submission Error at start: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return back()->withErrors(['error' => 'Submission failed: ' . $e->getMessage()])->withInput();
        }

        try {
            $submission = \App\Models\AssignmentSubmission::where('assignment_id', $assignmentId)
                ->where('student_id', Auth::id())
                ->first();

            $isEditing = (bool) $submission;
            $previousAudioPath = $submission->audio_file_path ?? null;
            $audioReplacementPath = null;
            $hasNewAudio = $request->filled('recorded_audio') || $request->hasFile('audio_file');

            if ($isEditing && $this->submissionEditingClosed($assignment)) {
                return back()->withErrors([
                    'error' => 'The due date for this assignment has passed, so this submission can no longer be edited.',
                ])->withInput();
            }

            if (!$submission) {
                $submission = new \App\Models\AssignmentSubmission();
                $submission->assignment_id = $assignmentId;
                $submission->student_id = Auth::id();
            }

            $submission->text_submission = $validated['text_submission'] ?? null;
            $submission->status = 'submitted';
            $submission->submitted_at = now();

            if ($isEditing) {
                // Editing invalidates stale grading, feedback, AI reviews, and error logs.
                \App\Models\Score::where('assignment_id', $assignmentId)
                    ->where('user_id', Auth::id())
                    ->delete();
                \App\Models\TajweedErrorLog::where('assignment_submission_id', $submission->id)->delete();
                \App\Models\TeacherAiReview::where('assignment_submission_id', $submission->id)->delete();
            }

            if ($hasNewAudio) {
                $submission->transcription = null;
                $submission->tajweed_analysis = null;
            }

            if ($request->has('transcription') && !empty(trim($request->transcription))) {
                $submission->transcription = trim($request->transcription);
            }

            if ($request->filled('quranlab_analysis')) {
                $report = json_decode($validated['quranlab_analysis'], true);
                if (is_array($report)
                    && in_array($report['status'] ?? null, ['judged', 'heard-only', 'unavailable'], true)
                    && (($report['status'] ?? null) !== 'judged' || is_array($report['result'] ?? null))) {
                    $submission->tajweed_analysis = [
                        'source' => 'quranlab-web-sdk',
                        'validation' => 'unverified',
                        'report' => $report,
                    ];
                } else {
                    \Log::warning('Discarded invalid Quran Lab report for assignment submission.', [
                        'assignment_id' => $assignmentId,
                        'student_id' => Auth::id(),
                    ]);
                }
            }

            if ($request->has('recorded_audio') && !empty($request->recorded_audio)) {
                $audioData = $request->recorded_audio;

                \Log::info('Processing live recording audio data');
                \Log::info('Audio data prefix: ' . substr($audioData, 0, 50));

                if (preg_match('/^data:audio\/([^;,]+)(?:;codecs=[^;,]+)?;base64,(.+)$/', $audioData, $matches)) {
                    $extension = $matches[1];
                    $data = base64_decode($matches[2]);

                    \Log::info('Audio format detected: ' . $extension . ', Data size: ' . strlen($data) . ' bytes');

                    if ($extension === 'webm') {
                        $extension = 'webm';
                    }

                    $filename = time() . '_' . uniqid() . '.' . $extension;
                    $destinationPath = storage_path('app/public/submissions');

                    if (!file_exists($destinationPath)) {
                        mkdir($destinationPath, 0755, true);
                    }

                    $fullPath = $destinationPath . '/' . $filename;

                    if (file_put_contents($fullPath, $data)) {
                        $submission->audio_file_path = 'submissions/' . $filename;
                        $audioReplacementPath = $submission->audio_file_path;
                        \Log::info('[OK] Live recording audio saved successfully: ' . $submission->audio_file_path . ' (Size: ' . strlen($data) . ' bytes)');
                    } else {
                        \Log::error('Failed to save live recording audio file');
                    }
                } else {
                    \Log::error('Invalid audio data format from live recording');
                    \Log::error('Expected format: data:audio/TYPE;base64,DATA');
                    \Log::error('Received format: ' . substr($audioData, 0, 100));
                }
            } elseif ($request->hasFile('audio_file')) {
                $file = $request->file('audio_file');

                \Log::info('Processing uploaded audio file');
                \Log::info('File original name: ' . $file->getClientOriginalName());
                \Log::info('File size: ' . $file->getSize() . ' bytes');
                \Log::info('File mime type: ' . $file->getMimeType());
                \Log::info('File extension: ' . $file->getClientOriginalExtension());
                \Log::info('File is valid: ' . ($file->isValid() ? 'Yes' : 'No'));

                if ($file->isValid() && $file->getSize() > 0) {
                    $extension = $file->getClientOriginalExtension() ?: 'webm';
                    $filename = time() . '_' . uniqid() . '.' . $extension;

                    try {
                        $path = $file->storeAs('submissions', $filename, 'public');
                        $submission->audio_file_path = $path;
                        $audioReplacementPath = $path;
                        \Log::info('[OK] Audio file uploaded successfully: ' . $path);
                    } catch (\Exception $e) {
                        \Log::error('Failed to store uploaded file: ' . $e->getMessage());
                        throw new \Exception('Failed to upload audio file: ' . $e->getMessage());
                    }
                } else {
                    \Log::error('File is invalid or empty');
                    throw new \Exception('Uploaded file is invalid or empty');
                }
            }

            try {
                $submission->save();
                \Log::info('[OK] Submission saved successfully with ID: ' . $submission->id);

                if ($audioReplacementPath && $previousAudioPath && $previousAudioPath !== $audioReplacementPath) {
                    $this->removeStoredAudio($previousAudioPath);
                }
            } catch (\Exception $e) {
                \Log::error('Failed to save submission: ' . $e->getMessage());
                \Log::error('Stack trace: ' . $e->getTraceAsString());
                throw new \Exception('Failed to save submission: ' . $e->getMessage());
            }

            return redirect()->route('assignment.show', $assignment->assignment_id)
                ->with('success', 'Assignment submitted. Any available TajweedFormer feedback is for practice only; your teacher grades separately.');
        } catch (\Exception $e) {
            \Log::error('=== Assignment Submission FAILED ===');
            \Log::error('Error: ' . $e->getMessage());
            \Log::error('File: ' . $e->getFile() . ' Line: ' . $e->getLine());
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            try {
                $assignment = \App\Models\Assignment::findOrFail($assignmentId);
                return redirect()->route('student.assignment.submit', $assignmentId)
                    ->withErrors(['error' => 'Submission processing failed: ' . $e->getMessage() . '. Please try again or contact support.'])
                    ->withInput();
            } catch (\Exception $innerE) {
                return redirect()->route('home')
                    ->withErrors(['error' => 'Submission failed: ' . $e->getMessage()])
                    ->withInput();
            }
        }
    }
    
    /**
     * Run the full recitation analysis before anything is submitted.
     *
     * The audio is kept in a short-lived preview cache. If the student then
     * submits, storeSubmission() reuses this exact analysis instead of running
     * the recognizer a second time.
     */
    private function submissionEditingClosed($assignment): bool
    {
        return !empty($assignment->due_date) && now()->greaterThan($assignment->due_date);
    }

    public function destroySubmission($assignmentId)
    {
        $assignment = \App\Models\Assignment::findOrFail($assignmentId);

        $student = Student::find(Auth::id());
        if (!$student) {
            abort(403, 'Student account not found.');
        }

        if (!$student->classrooms()->where('class_id', $assignment->class_id)->exists()) {
            abort(403, 'You are not enrolled in this class.');
        }

        if ($this->submissionEditingClosed($assignment)) {
            return back()->with('warning', 'The due date for this assignment has passed, so this submission can no longer be removed.');
        }

        $submission = \App\Models\AssignmentSubmission::where('assignment_id', $assignment->assignment_id)
            ->where('student_id', Auth::id())
            ->firstOrFail();

        $audioPath = $submission->audio_file_path;

        \DB::transaction(function () use ($submission, $assignment, $audioPath) {
            \App\Models\Score::where('assignment_id', $assignment->assignment_id)
                ->where('user_id', Auth::id())
                ->delete();
            \App\Models\TajweedErrorLog::where('assignment_submission_id', $submission->id)->delete();
            \App\Models\TeacherAiReview::where('assignment_submission_id', $submission->id)->delete();
            $submission->delete();

            if ($audioPath) {
                $this->removeStoredAudio($audioPath);
            }
        });

        return redirect()->route('classroom.show', $assignment->class_id)
            ->with('success', 'Submission removed successfully.');
    }

    private function removeStoredAudio($audioPath): void
    {
        $audioPath = trim((string) $audioPath);
        if ($audioPath === '') {
            return;
        }

        \Storage::disk('public')->delete($audioPath);

        // Python creates a temporary converted WAV beside uploaded WebM audio.
        if (preg_match('/\.webm$/i', $audioPath)) {
            \Storage::disk('public')->delete(preg_replace('/\.webm$/i', '_converted.wav', $audioPath));
        }
    }

    public function viewSubmission($assignmentId)
    {
        $assignment = \App\Models\Assignment::with('material', 'classroom')->findOrFail($assignmentId);
        $submission = \App\Models\AssignmentSubmission::where('assignment_id', $assignmentId)
            ->where('student_id', Auth::id())
            ->firstOrFail();
        
        return view('assignment.view', compact('assignment', 'submission'));
    }

    public function practice()
    {
        return view('practice.index');
    }

    public function practiceVerse()
    {
        try {
            $surahNumber = (int) request()->query('surah_number', random_int(1, 114));
            $surahNumber = max(1, min(114, $surahNumber));

            // Optional specific ayah (practice picker). Absent/invalid =
            // random ayah within the surah, as before.
            $requestedAyah = request()->query('ayah_number');
            $requestedAyah = ($requestedAyah !== null && $requestedAyah !== '') ? (int) $requestedAyah : null;
            if ($requestedAyah !== null && $requestedAyah < 1) {
                $requestedAyah = null;
            }

            $chapterResp = Http::timeout(15)->get(
                "https://api.qurancdn.com/api/qdc/chapters/{$surahNumber}",
                ['language' => 'en']
            );
            $versesResp = Http::timeout(15)->get(
                "https://api.qurancdn.com/api/qdc/verses/by_chapter/{$surahNumber}",
                [
                    'translations' => 131,
                    'per_page'     => 300,
                    'page'         => 1,
                    'fields'       => 'text_uthmani_tajweed,text_uthmani',
                ]
            );

            if ($chapterResp->failed() || $versesResp->failed()) {
                Log::error("Practice verse API failed for Surah {$surahNumber}", [
                    'chapter_status' => $chapterResp->status(),
                    'verses_status'  => $versesResp->status(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Could not load practice verse from API.',
                ], 502);
            }

            $chapter = $chapterResp->json('chapter');
            $verses = $versesResp->json('verses') ?? [];

            if (empty($chapter) || empty($verses)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No verses found for this Surah.',
                ], 404);
            }

            $selectedVerse = null;
            if ($requestedAyah !== null) {
                foreach ($verses as $candidate) {
                    $candidateParts = explode(':', $candidate['verse_key'] ?? '0:0');
                    if ((int) ($candidateParts[1] ?? 0) === $requestedAyah) {
                        $selectedVerse = $candidate;
                        break;
                    }
                }

                if (!$selectedVerse) {
                    return response()->json([
                        'success' => false,
                        'message' => "Ayah {$requestedAyah} not found in Surah {$surahNumber}.",
                    ], 404);
                }
            } else {
                $selectedVerse = $verses[array_rand($verses)];
            }

            $verseParts = explode(':', $selectedVerse['verse_key'] ?? '0:1');
            $verseNum = (int) ($verseParts[1] ?? 1);

            $surahPadded = str_pad((string) $surahNumber, 3, '0', STR_PAD_LEFT);
            $versePadded = str_pad((string) $verseNum, 3, '0', STR_PAD_LEFT);

            $tajweedText = $selectedVerse['text_uthmani_tajweed'] ?? $selectedVerse['text_uthmani'] ?? '';
            $plainText = $selectedVerse['text_uthmani'] ?? trim(strip_tags($tajweedText));
            $translationText = strip_tags($selectedVerse['translations'][0]['text'] ?? '');

            return response()->json([
                'success' => true,
                'verse' => [
                    'surahNumber'      => (int) ($chapter['id'] ?? $surahNumber),
                    'surahNameArabic'  => $chapter['name_arabic'] ?? '',
                    'surahNameEnglish' => $chapter['name_simple'] ?? '',
                    'ayahNumber'       => $verseNum,
                    'versesCount'      => count($verses),
                    'textTajweed'      => $tajweedText,
                    'textPlain'        => $plainText,
                    'translation'      => $translationText,
                    'audio'            => "https://verses.quran.com/Alafasy/mp3/{$surahPadded}{$versePadded}.mp3",
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to load practice verse: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Could not load practice verse. Please try again.',
            ], 500);
        }
    }

    public function memorization()
    {
        $studentId = Auth::id();
        $memorizedRows = \App\Models\MemorizationStatus::query()
            ->where('student_id', $studentId)
            ->where('status', 'memorized')
            ->get(['surah_number', 'ayah_number']);

        $memorizedAyahs = $memorizedRows->groupBy(
            fn ($row) => (int) $row->surah_number
        );

        $memorizedSurahs = [];
        $partialSurahs = [];
        $verseCounts = [];

        try {
            $chapterResponse = Http::timeout(15)->get(
                'https://api.qurancdn.com/api/qdc/chapters',
                ['language' => 'en']
            );
            $chapters = $chapterResponse->ok()
                ? ($chapterResponse->json('chapters') ?? [])
                : [];
        } catch (\Exception $e) {
            $chapters = [];
            Log::warning('Could not load Quran verse counts for memorization status: ' . $e->getMessage());
        }

        foreach ($chapters as $chapter) {
            $surahNumber = (int) ($chapter['id'] ?? 0);
            $verseCount = (int) ($chapter['verses_count'] ?? 0);
            if ($surahNumber > 0 && $verseCount > 0) {
                $verseCounts[$surahNumber] = $verseCount;
            }
        }

        for ($surahNumber = 1; $surahNumber <= 114; $surahNumber++) {
            $doneAyahs = collect($memorizedAyahs->get($surahNumber, collect()))
                ->pluck('ayah_number')
                ->map(fn ($n) => (int) $n)
                ->unique()
                ->values();

            if ($doneAyahs->isEmpty()) {
                continue;
            }

            $partialSurahs[] = $surahNumber;
            $verseCount = (int) ($verseCounts[$surahNumber] ?? 0);
            if ($verseCount > 0) {
                $requiredAyahs = collect(range(1, $verseCount));
                if ($requiredAyahs->diff($doneAyahs)->isEmpty()) {
                    $memorizedSurahs[] = $surahNumber;
                }
            }
        }

        // Keep fully memorized surahs out of the in-progress group.
        $partialSurahs = array_values(array_diff($partialSurahs, $memorizedSurahs));

        return view('students.memorization', compact(
            'memorizedSurahs',
            'partialSurahs'
        ));
    }

    public function memorizeSession($surah_number)
    {
        try {
            $chapterResp = Http::timeout(15)->get(
                "https://api.qurancdn.com/api/qdc/chapters/{$surah_number}",
                ['language' => 'en']
            );
            $versesResp = Http::timeout(15)->get(
                "https://api.qurancdn.com/api/qdc/verses/by_chapter/{$surah_number}",
                ['per_page' => 300, 'page' => 1, 'fields' => 'text_uthmani']
            );

            if ($chapterResp->failed() || $versesResp->failed()) {
                return back()->withErrors(['error' => 'Could not load Surah data.']);
            }

            $chapter = $chapterResp->json('chapter');
            $verses  = $versesResp->json('verses') ?? [];

            $ayahs = collect($verses)->map(function ($verse) {
                [, $verseNum] = explode(':', $verse['verse_key']);
                return [
                    'number' => (int) $verseNum,
                    'text'   => $verse['text_uthmani'] ?? '',
                ];
            })->values()->toArray();

            $surahData = [
                'number'      => $chapter['id'],
                'name'        => $chapter['name_arabic'],
                'englishName' => $chapter['name_simple'],
                'totalAyahs'  => $chapter['verses_count'],
            ];

            return view('students.memorization_session', compact('surahData', 'ayahs'));
        } catch (\Exception $e) {
            Log::error('Failed to load memorization session: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Could not load Surah data. Please try again.']);
        }
    }

    public function surahDetails($surah_number)
    {
        try {
            $chapterResp = Http::timeout(15)->get(
                "https://api.qurancdn.com/api/qdc/chapters/{$surah_number}",
                ['language' => 'en']
            );
            $versesResp = Http::timeout(15)->get(
                "https://api.qurancdn.com/api/qdc/verses/by_chapter/{$surah_number}",
                [
                    'translations' => 131,
                    'per_page'     => 300,
                    'page'         => 1,
                    'fields'       => 'text_uthmani_tajweed,text_uthmani',
                ]
            );

            if ($chapterResp->failed() || $versesResp->failed()) {
                Log::error("API request failed for Surah {$surah_number}", [
                    'chapter_status' => $chapterResp->status(),
                    'verses_status'  => $versesResp->status(),
                    'chapter_body'   => substr($chapterResp->body(), 0, 300),
                    'verses_body'    => substr($versesResp->body(), 0, 300),
                ]);
                return back()->withErrors(['error' => 'Could not load Surah details from the API.']);
            }

            $chapter = $chapterResp->json('chapter');
            $verses  = $versesResp->json('verses') ?? [];

            $mergedAyahs = [];
            foreach ($verses as $verse) {
                $verseKey = $verse['verse_key']; 
                [, $verseNum] = explode(':', $verseKey);
                $surahPadded = str_pad($surah_number, 3, '0', STR_PAD_LEFT);
                $versePadded = str_pad($verseNum, 3, '0', STR_PAD_LEFT);

                $translationText = strip_tags(
                    $verse['translations'][0]['text'] ?? ''
                );

                $mergedAyahs[] = [
                    'number'        => $verse['id'],
                    'text'          => $verse['text_uthmani_tajweed'] ?? $verse['text_uthmani'] ?? '',
                    'numberInSurah' => (int) $verseNum,
                    'translation'   => $translationText,
                    'audio'         => "https://verses.quran.com/Alafasy/mp3/{$surahPadded}{$versePadded}.mp3",
                ];
            }

            $surahData = [
                'number'                  => $chapter['id'],
                'name'                    => $chapter['name_arabic'],
                'englishName'             => $chapter['name_simple'],
                'englishNameTranslation'  => $chapter['translated_name']['name'] ?? '',
                'revelationType'          => ucfirst($chapter['revelation_place'] ?? ''),
                'numberOfAyahs'           => $chapter['verses_count'],
                'ayahs'                   => $mergedAyahs,
            ];

            $statuses = \App\Models\MemorizationStatus::where('student_id', Auth::id())
                ->where('surah_number', $surah_number)
                ->pluck('status', 'ayah_number')
                ->toArray();

            return view('students.surah_details', compact('surahData', 'statuses'));
        } catch (\Exception $e) {
            Log::error("Failed to fetch Surah details for Surah {$surah_number}: " . $e->getMessage());
            return back()->withErrors(['error' => 'Could not load Surah details. Please try again.']);
        }
    }

    public function submitPractice(Request $request)
    {
        $validated = $request->validate([
            'audio_file' => 'required|file|max:10240',
            'surah_number' => 'required|integer|min:1|max:114',
            'ayah_number' => 'required|integer|min:1|max:286',
            'transcription' => 'nullable|string|max:20000',
            'quranlab_analysis' => 'nullable|json|max:65536',
        ]);

        $report = null;
        if (!empty($validated['quranlab_analysis'])) {
            $report = json_decode($validated['quranlab_analysis'], true);
            if (!is_array($report)
                || !in_array($report['status'] ?? null, ['judged', 'heard-only', 'unavailable'], true)
                || (($report['status'] ?? null) === 'judged' && !is_array($report['result'] ?? null))) {
                return response()->json([
                    'success' => false,
                    'message' => 'The browser feedback payload is invalid. The audio was not saved.',
                ], 422);
            }
        }

        $file = $request->file('audio_file');
        if (!$file || !$file->isValid()) {
            return response()->json([
                'success' => false,
                'message' => 'The recording upload is invalid.',
            ], 422);
        }

        $extension = strtolower((string) ($file->getClientOriginalExtension() ?: 'webm'));
        $extension = preg_replace('/[^a-z0-9]/', '', $extension) ?: 'webm';
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $audioPath = null;

        try {
            $audioPath = $file->storeAs('practice_recordings', $filename, 'public');
            if (!$audioPath) {
                throw new \RuntimeException('The practice recording could not be stored.');
            }

            $storedAnalysis = is_array($report)
                ? [
                    'source' => 'quranlab-web-sdk',
                    'validation' => 'unverified',
                    'report' => $report,
                ]
                : null;

            $session = \App\Models\PracticeSession::create([
                'student_id' => Auth::id(),
                'surah_number' => $validated['surah_number'],
                'ayah_number' => $validated['ayah_number'],
                'audio_path' => basename($audioPath),
                'accuracy_score' => null,
                'tajweed_analysis' => $storedAnalysis,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Practice recording saved.',
                'audio_path' => $audioPath,
                'practice_session_id' => $session->id,
                'analysis' => $report,
            ]);
        } catch (\Throwable $e) {
            if ($audioPath) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($audioPath);
            }
            \Log::error('Practice recording save failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'The practice recording could not be saved.',
            ], 500);
        }
    }

    public function destroyPractice(int $practiceSession)
    {
        $session = PracticeSession::where('student_id', Auth::id())->find($practiceSession);
        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'This saved practice take could not be found.',
            ], 404);
        }

        $audioPath = 'practice_recordings/' . basename($session->audio_path);
        $disk = Storage::disk('public');

        try {
            DB::transaction(function () use ($session, $audioPath, $disk) {
                if (!$session->delete()) {
                    throw new \RuntimeException('The saved practice session could not be deleted.');
                }
                if ($disk->exists($audioPath) && !$disk->delete($audioPath)) {
                    throw new \RuntimeException('The saved practice audio could not be deleted.');
                }
            });
        } catch (\Throwable $e) {
            Log::error('Practice recording deletion failed: ' . $e->getMessage(), [
                'practice_session_id' => $session->id,
                'student_id' => Auth::id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'We could not delete this saved take. Please try again.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'The saved recording and feedback were deleted.',
        ]);
    }

    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    public function show(Student $student)
    {
        $student->load('user', 'classrooms.teacher', 'classrooms.assignments', 'scores');
        
        // Calculate statistics for dashboard
        $enrolledClassesCount = $student->classrooms->count();
        
        $assignments = $student->classrooms->flatMap(function($classroom) {
            return $classroom->assignments;
        });
        
        $completedAssignmentIds = $student->scores->pluck('assignment_id')->unique();
        $pendingAssignments = $assignments->whereNotIn('id', $completedAssignmentIds)->count();
        $completedAssignments = $completedAssignmentIds->count();
        
        $averageScore = $student->scores->avg('score') ?? 0;
        $averageScore = round($averageScore, 1);
        
        $recentScores = $student->scores()
            ->with('assignment')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();
        
        $enrolledClasses = $student->classrooms;
        
        return view('students.show', compact(
            'student',
            'enrolledClassesCount',
            'pendingAssignments',
            'completedAssignments',
            'averageScore',
            'recentScores',
            'enrolledClasses'
        ));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Student $student)
    {
        $student->load('user', 'classrooms.teacher', 'classrooms.assignments', 'scores');
        
        // Calculate statistics for dashboard
        $enrolledClassesCount = $student->classrooms->count();
        
        $assignments = $student->classrooms->flatMap(function($classroom) {
            return $classroom->assignments;
        });
        
        $completedAssignmentIds = $student->scores->pluck('assignment_id')->unique();
        $pendingAssignments = $assignments->whereNotIn('id', $completedAssignmentIds)->count();
        $completedAssignments = $completedAssignmentIds->count();
        
        $averageScore = $student->scores->avg('score') ?? 0;
        $averageScore = round($averageScore, 1);
        
        $recentScores = $student->scores()
            ->with('assignment')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();
        
        $enrolledClasses = $student->classrooms;
        
        return view('students.edit', compact(
            'student',
            'enrolledClassesCount',
            'pendingAssignments',
            'completedAssignments',
            'averageScore',
            'recentScores',
            'enrolledClasses'
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Student $student)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'biodata' => 'nullable|string',
            'current_level' => 'nullable|string|max:100',
            'email' => 'required|email|unique:users,email,' . $student->id,
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|min:8|confirmed',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        // Update student info
        $student->update([
            'name' => $validated['name'],
            'biodata' => $validated['biodata'],
            'current_level' => $validated['current_level'],
        ]);

        // Update user email, phone, and password if provided
        $user = $student->user;
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;
        
        // Handle profile picture upload
        if ($request->hasFile('profile_picture')) {
            // Delete old profile picture if exists
            if ($user->profile_picture && \Storage::disk('public')->exists($user->profile_picture)) {
                \Storage::disk('public')->delete($user->profile_picture);
            }
            
            $path = $request->file('profile_picture')->store('profile_pictures', 'public');
            $user->profile_picture = $path;
        }
        
        if (!empty($validated['password'])) {
            $user->password = bcrypt($validated['password']);
        }
        
        $user->save();

        return redirect()->route('students.show', $student->id)->with('success', 'Profile updated successfully!');
    }

    /**
     * Analyze Tajweed rules using Qurancdn data and Python audio analysis.
     */
    private function fetchQuranVerseRange($surah, $startVerse, $endVerse)
    {
        $surahNumber = $this->getSurahNumber($surah);
        $startVerse = max(1, (int) $startVerse);
        $endVerse = max($startVerse, (int) ($endVerse ?? $startVerse));

        if (!$surahNumber) {
            \Log::error('Unable to resolve surah number for verse fetch', [
                'surah' => $surah,
                'start_verse' => $startVerse,
                'end_verse' => $endVerse,
            ]);

            return [
                'arabic_html' => '',
                'arabic_plain' => '',
                'translation' => '',
                'audio_urls' => [],
            ];
        }

        try {
            $response = Http::timeout(15)->get(
                "https://api.qurancdn.com/api/qdc/verses/by_chapter/{$surahNumber}",
                [
                    'translations' => 131,
                    'per_page' => 300,
                    'page' => 1,
                    'fields' => 'text_uthmani_tajweed,text_uthmani',
                ]
            );

            if ($response->failed()) {
                \Log::error("Failed to fetch verses from Qurancdn for Surah {$surahNumber}", [
                    'status' => $response->status(),
                    'body' => substr($response->body(), 0, 300),
                ]);

                return [
                    'arabic_html' => '',
                    'arabic_plain' => '',
                    'translation' => '',
                    'audio_urls' => [],
                ];
            }

            $verses = collect($response->json('verses') ?? [])
                ->filter(function ($verse) use ($surahNumber, $startVerse, $endVerse) {
                    $parts = explode(':', $verse['verse_key'] ?? '0:0');
                    $chapter = (int) ($parts[0] ?? 0);
                    $verseNumber = (int) ($parts[1] ?? 0);

                    return $chapter === $surahNumber
                        && $verseNumber >= $startVerse
                        && $verseNumber <= $endVerse;
                })
                ->sortBy(function ($verse) {
                    $parts = explode(':', $verse['verse_key'] ?? '0:0');
                    return (int) ($parts[1] ?? 0);
                })
                ->values();

            if ($verses->isEmpty()) {
                \Log::warning("No verses found for Surah {$surahNumber}, verses {$startVerse}-{$endVerse}");

                return [
                    'arabic_html' => '',
                    'arabic_plain' => '',
                    'translation' => '',
                    'audio_urls' => [],
                ];
            }

            $arabicHtml = $verses
                ->map(function ($verse) {
                    return $verse['text_uthmani_tajweed'] ?? $verse['text_uthmani'] ?? '';
                })
                ->filter()
                ->implode(' ۝ ');

            $arabicPlain = $verses
                ->map(function ($verse) {
                    if (!empty($verse['text_uthmani'])) {
                        return $verse['text_uthmani'];
                    }

                    return trim(strip_tags($verse['text_uthmani_tajweed'] ?? ''));
                })
                ->filter()
                ->implode(' ۝ ');

            $translation = $verses
                ->map(function ($verse) {
                    return strip_tags($verse['translations'][0]['text'] ?? '');
                })
                ->filter()
                ->implode(PHP_EOL);

            $audioUrls = $verses
                ->map(function ($verse) use ($surahNumber) {
                    $parts = explode(':', $verse['verse_key'] ?? '0:0');
                    $chapter = (int) ($parts[0] ?? $surahNumber);
                    $verseNumber = (int) ($parts[1] ?? 0);

                    if ($verseNumber < 1) {
                        return null;
                    }

                    $surahPadded = str_pad((string) $chapter, 3, '0', STR_PAD_LEFT);
                    $versePadded = str_pad((string) $verseNumber, 3, '0', STR_PAD_LEFT);

                    return [
                        'verse' => "{$chapter}:{$verseNumber}",
                        'url' => "https://verses.quran.com/Alafasy/mp3/{$surahPadded}{$versePadded}.mp3",
                        'number' => $verse['id'] ?? $verseNumber,
                        'text' => $verse['text_uthmani'] ?? '',
                    ];
                })
                ->filter()
                ->values()
                ->all();

            return [
                'arabic_html' => $arabicHtml,
                'arabic_plain' => $arabicPlain,
                'translation' => $translation,
                'audio_urls' => $audioUrls,
            ];
        } catch (\Exception $e) {
            \Log::error('Error fetching Quran verse range: ' . $e->getMessage());

            return [
                'arabic_html' => '',
                'arabic_plain' => '',
                'translation' => '',
                'audio_urls' => [],
            ];
        }
    }

    /**
     * Get plain Quran text for analysis.
     */
    private function getSurahNumber($surahName)
    {
        if (is_numeric($surahName)) {
            $value = (int) $surahName;
            if ($value >= 1 && $value <= 114) {
                return $value;
            }
        }

        $surahName = trim((string) $surahName);
        if ($surahName === '') {
            return null;
        }

        // Handle values like "2", "2. Al-Baqarah", or "2 - Al-Baqarah".
        if (preg_match('/^(\d{1,3})\b/', $surahName, $matches)) {
            $value = (int) $matches[1];
            if ($value >= 1 && $value <= 114) {
                return $value;
            }
        }

        $surahs = [
            // API format (with proper Arabic transliteration)
            'Al-Faatiha' => 1, 'Al-Baqara' => 2, 'Aal-i-Imraan' => 3, 'An-Nisaa' => 4,
            'Al-Maaida' => 5, 'Al-An\'aam' => 6, 'Al-A\'raaf' => 7, 'Al-Anfaal' => 8,
            'At-Tawba' => 9, 'Yunus' => 10, 'Hud' => 11, 'Yusuf' => 12,
            'Ar-Ra\'d' => 13, 'Ibrahim' => 14, 'Al-Hijr' => 15, 'An-Nahl' => 16,
            'Al-Israa' => 17, 'Al-Kahf' => 18, 'Maryam' => 19, 'Taa-Haa' => 20,
            'Al-Anbiyaa' => 21, 'Al-Hajj' => 22, 'Al-Muminoon' => 23, 'An-Noor' => 24,
            'Al-Furqaan' => 25, 'Ash-Shu\'araa' => 26, 'An-Naml' => 27, 'Al-Qasas' => 28,
            'Al-Ankaboot' => 29, 'Ar-Room' => 30, 'Luqman' => 31, 'As-Sajda' => 32,
            'Al-Ahzaab' => 33, 'Saba' => 34, 'Faatir' => 35, 'Yaseen' => 36,
            'As-Saaffaat' => 37, 'Saad' => 38, 'Az-Zumar' => 39, 'Ghafir' => 40,
            'Fussilat' => 41, 'Ash-Shura' => 42, 'Az-Zukhruf' => 43, 'Ad-Dukhaan' => 44,
            'Al-Jaathiya' => 45, 'Al-Ahqaf' => 46, 'Muhammad' => 47, 'Al-Fath' => 48,
            'Al-Hujuraat' => 49, 'Qaaf' => 50, 'Adh-Dhaariyat' => 51, 'At-Tur' => 52,
            'An-Najm' => 53, 'Al-Qamar' => 54, 'Ar-Rahmaan' => 55, 'Al-Waaqia' => 56,
            'Al-Hadid' => 57, 'Al-Mujaadila' => 58, 'Al-Hashr' => 59, 'Al-Mumtahana' => 60,
            'As-Saff' => 61, 'Al-Jumu\'a' => 62, 'Al-Munaafiqoon' => 63, 'At-Taghaabun' => 64,
            'At-Talaaq' => 65, 'At-Tahrim' => 66, 'Al-Mulk' => 67, 'Al-Qalam' => 68,
            'Al-Haaqqa' => 69, 'Al-Ma\'aarij' => 70, 'Nooh' => 71, 'Al-Jinn' => 72,
            'Al-Muzzammil' => 73, 'Al-Muddaththir' => 74, 'Al-Qiyaama' => 75, 'Al-Insaan' => 76,
            'Al-Mursalaat' => 77, 'An-Naba' => 78, 'An-Naazi\'aat' => 79, 'Abasa' => 80,
            'At-Takwir' => 81, 'Al-Infitaar' => 82, 'Al-Mutaffifin' => 83, 'Al-Inshiqaaq' => 84,
            'Al-Burooj' => 85, 'At-Taariq' => 86, 'Al-A\'laa' => 87, 'Al-Ghaashiya' => 88,
            'Al-Fajr' => 89, 'Al-Balad' => 90, 'Ash-Shams' => 91, 'Al-Lail' => 92,
            'Ad-Dhuhaa' => 93, 'Ash-Sharh' => 94, 'At-Tin' => 95, 'Al-Alaq' => 96,
            'Al-Qadr' => 97, 'Al-Bayyina' => 98, 'Az-Zalzala' => 99, 'Az-Zalzalah' => 99, 'Al-Zalzalah' => 99, 'Al-Aadiyaat' => 100,
            'Al-Qaari\'a' => 101, 'At-Takaathur' => 102, 'Al-Asr' => 103, 'Al-Humaza' => 104,
            'Al-Fil' => 105, 'Quraish' => 106, 'Al-Maa\'oon' => 107, 'Al-Kawthar' => 108,
            'Al-Kaafiroon' => 109, 'An-Nasr' => 110, 'Al-Masad' => 111, 'Al-Ikhlaas' => 112,
            'Al-Falaq' => 113, 'An-Naas' => 114,
            
            // Common alternative spellings (no duplicates)
            'Al-Fatiha' => 1, 'Al-Baqarah' => 2, 'Ali Imran' => 3, 'An-Nisa' => 4,
            'Al-Ma\'idah' => 5, 'Al-An\'am' => 6, 'Al-A\'raf' => 7, 'Al-Anfal' => 8,
            'Tawbah' => 9, 'Al-Anbiya' => 21, 'Al-Mu\'minun' => 23, 'An-Nur' => 24, 
            'Al-Furqan' => 25, 'Al-Shu\'ara' => 26, 'Al-Ankabut' => 29, 'Ar-Rum' => 30, 
            'Al-Ahzab' => 33, 'Fatir' => 35, 'Ya-Sin' => 36, 'Yasin' => 36, 'As-Saffat' => 37, 
            'Sad' => 38, 'Zumar' => 39, 'Shura' => 42, 'Dukhan' => 44, 'Jathiya' => 45,
            'Ahqaf' => 46, 'Fath' => 48, 'Hujurat' => 49, 'Qaf' => 50,
            'Dhariyat' => 51, 'Tur' => 52, 'Najm' => 53, 'Rahman' => 55,
            'Waqia' => 56, 'Hadid' => 57, 'Mujadila' => 58, 'Hashr' => 59,
            'Mumtahana' => 60, 'Saff' => 61, 'Jumu\'a' => 62, 'Munafiqun' => 63,
            'Taghabun' => 64, 'Talaq' => 65, 'Tahrim' => 66, 'Mulk' => 67,
            'Qalam' => 68, 'Haaqqa' => 69, 'Ma\'arij' => 70, 'Nuh' => 71,
            'Jinn' => 72, 'Muzzammil' => 73, 'Muddathir' => 74, 'Qiyama' => 75,
            'Insan' => 76, 'Mursalat' => 77, 'Naba' => 78, 'Nazi\'at' => 79,
            'Takwir' => 81, 'Infitar' => 82, 'Mutaffifin' => 83,
            'Inshiqaq' => 84, 'Buruj' => 85, 'Tariq' => 86, 'A\'la' => 87,
            'Ghashiya' => 88, 'Fajr' => 89, 'Balad' => 90, 'Shams' => 91,
            'Lail' => 92, 'Duhaa' => 93, 'Sharh' => 94, 'Tin' => 95,
            'Alaq' => 96, 'Qadr' => 97, 'Bayyina' => 98, 'Zalzala' => 99,
            'Adiyat' => 100, 'Qari\'a' => 101, 'Takathur' => 102, 'Asr' => 103,
            'Humaza' => 104, 'Fil' => 105, 'Ma\'un' => 107,
            'Kawthar' => 108, 'Kafirun' => 109, 'Nasr' => 110, 'Masad' => 111,
            'Ikhlas' => 112, 'Falaq' => 113, 'Nas' => 114,
        ];

        if (isset($surahs[$surahName])) {
            return (int) $surahs[$surahName];
        }

        $normalize = static function (string $value): string {
            $value = strtolower($value);
            $value = preg_replace('/[^a-z0-9]+/', '', $value);
            return $value ?? '';
        };

        $normalizedInput = $normalize($surahName);
        if ($normalizedInput !== '') {
            foreach ($surahs as $name => $number) {
                if ($normalize((string) $name) === $normalizedInput) {
                    return (int) $number;
                }
            }
        }

        // Titles often embed the surah name in prose ("Surah Al-Ikhlas —
        // Madd practice"): accept a contained known name (length >= 4 to
        // avoid substring false positives like "tin" in "testing").
        if ($normalizedInput !== '') {
            foreach ($surahs as $name => $number) {
                $key = $normalize((string) $name);
                if (strlen($key) >= 4 && str_contains($normalizedInput, $key)) {
                    return (int) $number;
                }
            }
        }

        // Trailing number in titles like "Mad testing 2".
        if (preg_match('/(\d{1,3})\s*$/', $surahName, $trailing)) {
            $value = (int) $trailing[1];
            if ($value >= 1 && $value <= 114) {
                return $value;
            }
        }

        // Last-resort lookup from Qurancdn chapter names used by assignment forms.
        try {
            static $chapterIndex = null;

            if ($chapterIndex === null) {
                $chapterIndex = [];
                $response = Http::timeout(15)->get('https://api.qurancdn.com/api/qdc/chapters', [
                    'language' => 'en',
                ]);

                if ($response->ok()) {
                    $chapters = $response->json('chapters') ?? [];

                    foreach ($chapters as $chapter) {
                        $chapterNumber = (int) ($chapter['id'] ?? 0);
                        if ($chapterNumber < 1) {
                            continue;
                        }

                        $simpleName = (string) ($chapter['name_simple'] ?? '');
                        $translatedName = (string) (($chapter['translated_name']['name'] ?? ''));

                        foreach ([$simpleName, $translatedName] as $candidate) {
                            $candidateKey = $normalize($candidate);
                            if ($candidateKey !== '') {
                                $chapterIndex[$candidateKey] = $chapterNumber;
                            }
                        }
                    }
                }
            }

            if ($normalizedInput !== '' && isset($chapterIndex[$normalizedInput])) {
                return (int) $chapterIndex[$normalizedInput];
            }
        } catch (\Exception $e) {
            \Log::warning('Qurancdn surah lookup failed: ' . $e->getMessage());
        }

        \Log::warning('Unable to map surah name to a valid surah number', [
            'surah' => $surahName,
        ]);

        return null;
    }
    
    public function progress()
    {
        $userId = Auth::id();
        $practiceAttempts = \App\Models\PracticeSession::where('student_id', $userId)->count();
        $submissions = \App\Models\AssignmentSubmission::where('student_id', $userId)
            ->with('assignment')
            ->get();

        $teacherGrades = $submissions->map(function ($submission) {
            $score = $submission->score;
            $totalMarks = $submission->assignment->total_marks ?? 0;

            return $score && $totalMarks > 0
                ? ($score->score / $totalMarks) * 100
                : null;
        })->filter(fn ($score) => $score !== null);

        return view('students.progress', [
            'practiceAttempts' => $practiceAttempts,
            'assignmentSubmissions' => $submissions->count(),
            'gradedAssignments' => $teacherGrades->count(),
            'averageTeacherGrade' => $teacherGrades->isNotEmpty()
                ? round($teacherGrades->avg(), 1)
                : null,
        ]);
    }

    /**
     * Get the appropriate Python command for the system
     */
    public function updateMemorizationStatus(Request $request)
    {
        $validated = $request->validate([
            'surah_number' => 'required|integer|min:1|max:114',
            'ayah_number'  => 'required|integer|min:1',
            'status'       => 'required|in:not_memorized,in_progress,memorized',
        ]);

        \App\Models\MemorizationStatus::updateOrCreate(
            [
                'student_id'   => Auth::id(),
                'surah_number' => $validated['surah_number'],
                'ayah_number'  => $validated['ayah_number'],
            ],
            ['status' => $validated['status']]
        );

        return response()->json(['success' => true]);
    }

    public function transcribeAudioChunk(Request $request)
    {
        try {
            $request->validate([
                'audio_chunk' => 'required|string',
            ]);

            $audioData = $request->input('audio_chunk');

            // Decode the base64 audio data (expects data:audio/wav;base64,...)
            if (preg_match('/^data:audio\/(.*?);base64,(.*)$/', $audioData, $matches)) {
                $audioBinary = base64_decode($matches[2]);
            } else {
                $audioBinary = base64_decode($audioData);
            }

            if ($audioBinary === false || strlen($audioBinary) < 4096) {
                // Too short or empty; skip silently
                return response()->json(['text' => '']);
            }

            $apiKey = config('services.openai.api_key');
            if (empty($apiKey)) {
                Log::error('OpenAI API key not configured for live transcription.');
                return response()->json(['text' => ''], 500);
            }

            // Build Whisper prompt using the last portion of the transcript for context.
            $context = trim($request->input('context', ''));
            $seed    = '╪¿┘É╪│┘Æ┘à┘É ┘▒┘ä┘ä┘Ä┘æ┘ç┘É ┘▒┘ä╪▒┘Ä┘æ╪¡┘Æ┘à┘Ä┘░┘å┘É ┘▒┘ä╪▒┘Ä┘æ╪¡┘É┘è┘à┘É ┘▒┘ä┘Æ╪¡┘Ä┘à┘Æ╪»┘Å ┘ä┘É┘ä┘Ä┘æ┘ç┘É ╪▒┘Ä╪¿┘É┘æ ┘▒┘ä┘Æ╪╣┘Ä┘░┘ä┘Ä┘à┘É┘è┘å┘Ä ┘▒┘ä╪▒┘Ä┘æ╪¡┘Æ┘à┘Ä┘░┘å┘É ┘▒┘ä╪▒┘Ä┘æ╪¡┘É┘è┘à┘É ┘à┘Ä┘░┘ä┘É┘â┘É ┘è┘Ä┘ê┘Æ┘à┘É ┘▒┘ä╪»┘É┘æ┘è┘å┘É ╪Ñ┘É┘è┘Ä┘æ╪º┘â┘Ä ┘å┘Ä╪╣┘Æ╪¿┘Å╪»┘Å ┘ê┘Ä╪Ñ┘É┘è┘Ä┘æ╪º┘â┘Ä ┘å┘Ä╪│┘Æ╪¬┘Ä╪╣┘É┘è┘å┘Å';
            $prompt  = $context ? mb_substr($context, -200) : $seed;

            $whisperResp = Http::withHeaders(['Authorization' => 'Bearer ' . $apiKey])
                ->attach('file', $audioBinary, 'audio.wav', ['Content-Type' => 'audio/wav'])
                ->post('https://api.openai.com/v1/audio/transcriptions', [
                    'model'           => 'whisper-1',
                    'language'        => 'ar',
                    'response_format' => 'verbose_json',
                    'prompt'          => $prompt,
                    'temperature'     => 0,
                ]);

            if (!$whisperResp->successful()) {
                Log::error('OpenAI Whisper API error: ' . $whisperResp->status() . ' ' . $whisperResp->body());
                return response()->json(['text' => '']);
            }

            // Discard hallucinations: if Whisper signals no real speech detected, return nothing
            $segments    = $whisperResp->json('segments') ?? [];
            $noSpeechMax = collect($segments)->max('no_speech_prob') ?? 0;
            if ($noSpeechMax > 0.6) {
                return response()->json(['text' => '']);
            }

            $text = trim($whisperResp->json('text') ?? '');

            return response()->json(['text' => $text]);

        } catch (\Exception $e) {
            Log::error("Error in transcribeAudioChunk: " . $e->getMessage());
            return response()->json(['text' => ''], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Student $student)
    {
        //
    }
}
