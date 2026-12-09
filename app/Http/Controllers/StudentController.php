<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Classroom;
use App\Jobs\ProcessSubmissionAudio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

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
            
            // Plain expected text powers live word tracking and the pre-submit
            // AI check. Prefer the fetched verses, then the stored snapshot.
            $expectedPlain = '';
            if (is_array($verses)) {
                $expectedPlain = trim((string) ($verses['arabic_plain'] ?? ''));
                if ($expectedPlain === '' && !empty($verses['arabic_html'])) {
                    $expectedPlain = trim(strip_tags((string) $verses['arabic_html']));
                }
            }
            if ($expectedPlain === '' && !empty($assignment->expected_recitation)) {
                $expectedPlain = trim(strip_tags((string) $assignment->expected_recitation));
            }
            $expectedPlain = trim(html_entity_decode((string) $expectedPlain, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            $editingClosed = $submission && $this->submissionEditingClosed($assignment);

            \Log::info('Returning view with assignment data');
            return view('assignment.submit', compact('assignment', 'verses', 'submission', 'expectedPlain', 'editingClosed'));
            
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
                    'transcription' => 'nullable|string',
                    'recorded_audio' => 'nullable|string',
                    'preview_token' => 'nullable|string|max:64',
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

            // A preview token points at an audio file the student already had
            // analyzed. Submitting it reuses that analysis instead of running
            // the slow recognizer a second time.
            $preview = $this->readPreview($request->input('preview_token'), Auth::id(), $assignment->assignment_id);

            if ($request->filled('preview_token') && !$preview && !$hasNewAudio) {
                return back()->withErrors([
                    'error' => 'The checked recording expired before it was submitted. Please record again.',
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

            if ($preview) {
                try {
                    $extension = preg_replace('/[^a-z0-9]/i', '', (string) ($preview['extension'] ?: 'webm')) ?: 'webm';
                    $filename = time() . '_' . uniqid() . '.' . $extension;
                    $submissionsDir = storage_path('app/public/submissions');
                    if (!is_dir($submissionsDir)) {
                        mkdir($submissionsDir, 0755, true);
                    }

                    $destination = $submissionsDir . '/' . $filename;
                    if (!@copy($preview['audio_full_path'], $destination)) {
                        throw new \RuntimeException('The checked recording could not be saved.');
                    }

                    $submission->audio_file_path = 'submissions/' . $filename;
                    $submission->save();

                    $job = new ProcessSubmissionAudio(0);
                    $job->persistAnalysis($submission, $preview['analysis']);

                    if ($previousAudioPath && $previousAudioPath !== $submission->audio_file_path) {
                        $this->removeStoredAudio($previousAudioPath);
                    }

                    $this->discardPreview($preview['token'], $preview['extension']);

                    return redirect()->route('assignment.show', $assignment->assignment_id)
                        ->with('success', 'Assignment submitted with your checked recitation.');
                } catch (\Throwable $e) {
                    \Log::error('Failed to submit previewed audio: ' . $e->getMessage());
                    return back()->withErrors([
                        'error' => 'The checked recording could not be submitted. Please record again.',
                    ])->withInput();
                }
            }

            if ($request->has('transcription') && !empty(trim($request->transcription))) {
                $submission->transcription = trim($request->transcription);
                \Log::info('[OK] Transcription saved from request: ' . substr($submission->transcription, 0, 150));
            } else {
                \Log::info('[WARN] No transcription received in request');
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

            if ($submission->audio_file_path) {
                try {
                    \Log::info('Processing audio synchronously for submission #' . $submission->id);

                    ProcessSubmissionAudio::dispatchSync($submission->id);

                    \Log::info('[OK] Audio processed successfully');
                    return redirect()->route('classroom.show', $assignment->class_id)
                        ->with('success', 'Assignment submitted and analyzed successfully!');
                } catch (\Exception $e) {
                    \Log::error('Audio processing failed: ' . $e->getMessage());
                    return redirect()->route('classroom.show', $assignment->class_id)
                        ->with('warning', 'Assignment submitted but analysis failed. Teacher will grade manually.');
                }
            }

            \Log::info('[OK] Text submission saved successfully (no audio)');
            return redirect()->route('classroom.show', $assignment->class_id)
                ->with('success', 'Assignment submitted successfully!');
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
    public function previewSubmission(Request $request, $assignmentId)
    {
        set_time_limit(600);

        try {
            $assignment = \App\Models\Assignment::with('classroom')->findOrFail($assignmentId);
            $student = Student::find(Auth::id());

            if (!$student || !$student->classrooms()->where('class_id', $assignment->class_id)->exists()) {
                return response()->json(['error' => 'You are not enrolled in this class.'], 403);
            }

            $existing = \App\Models\AssignmentSubmission::where('assignment_id', $assignment->assignment_id)
                ->where('student_id', Auth::id())
                ->first();

            if ($existing && $this->submissionEditingClosed($assignment)) {
                return response()->json([
                    'error' => 'The due date for this assignment has passed, so this submission can no longer be edited.',
                ], 423);
            }

            $payload = $this->audioPayloadFromRequest($request);
            if ($payload === null) {
                return response()->json(['error' => 'Record your recitation or choose an audio file first.'], 422);
            }

            [$binary, $extension] = $payload;

            if (strlen($binary) < 4096) {
                return response()->json(['error' => 'That recording is too short to check. Please recite the passage and try again.'], 422);
            }

            if (strlen($binary) > 10 * 1024 * 1024) {
                return response()->json(['error' => 'That recording is too large to check. Please keep it under 10 MB.'], 422);
            }

            $token = bin2hex(random_bytes(24));
            $publicDir = storage_path('app/public/previews');
            if (!is_dir($publicDir)) {
                mkdir($publicDir, 0755, true);
            }

            $relativePath = 'previews/' . $token . '.' . $extension;
            $fullPath = storage_path('app/public/' . $relativePath);

            if (file_put_contents($fullPath, $binary) === false) {
                return response()->json(['error' => 'The recording could not be saved for checking.'], 500);
            }

            $job = new ProcessSubmissionAudio(0);
            $analysis = $job->analyzeStoredAudio($relativePath, $assignment);

            $expected = (string) ($analysis['expected_text'] ?? '');
            $heard = (string) ($analysis['whisper_transcription_raw']
                ?? $analysis['whisper_transcription']
                ?? $analysis['transcribed_text']
                ?? '');
            $alignment = \App\Services\ArabicTextAligner::compare($expected, $heard);

            $metaDir = storage_path('app/previews');
            if (!is_dir($metaDir)) {
                mkdir($metaDir, 0755, true);
            }

            file_put_contents(
                $metaDir . '/' . $token . '.json',
                json_encode([
                    'user_id' => Auth::id(),
                    'assignment_id' => $assignment->assignment_id,
                    'audio_path' => $relativePath,
                    'extension' => $extension,
                    'created_at' => time(),
                    'analysis' => $analysis,
                ], JSON_UNESCAPED_UNICODE)
            );

            $this->cleanupPreviewCache();

            return response()->json([
                'token' => $token,
                'analysis' => $this->buildPreviewPayload($analysis, $alignment, $expected, $heard),
            ]);
        } catch (\Throwable $e) {
            \Log::error('Preview analysis failed: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'error' => 'The AI check could not finish. You can still submit your recording; your teacher will review it.',
            ], 500);
        }
    }

    private function audioPayloadFromRequest(Request $request): ?array
    {
        if ($request->hasFile('audio_file')) {
            $file = $request->file('audio_file');
            if (!$file || !$file->isValid()) {
                return null;
            }

            $mime = (string) $file->getMimeType();
            $extension = strtolower((string) ($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'webm'));
            $extension = preg_replace('/[^a-z0-9]/i', '', $extension) ?: 'webm';

            $allowedExtensions = ['webm', 'mp3', 'wav', 'm4a', 'mp4', 'ogg', 'oga', 'opus', 'aac', 'flac', 'mpeg'];
            $looksLikeAudio = str_starts_with($mime, 'audio/')
                || str_starts_with($mime, 'video/')
                || in_array($extension, $allowedExtensions, true);

            if (!$looksLikeAudio) {
                return null;
            }

            if ($file->getSize() > 10 * 1024 * 1024) {
                return null;
            }

            $binary = file_get_contents($file->getRealPath());
            return $binary !== false ? [$binary, $extension] : null;
        }

        if ($request->filled('recorded_audio')) {
            $data = (string) $request->input('recorded_audio');

            if (preg_match('/^data:(?:audio|video)\/([^;,]+)(?:;codecs=[^;,]+)?;base64,(.+)$/s', $data, $matches)) {
                $extension = strtolower($matches[1]);
                $extension = $extension === 'mpeg' ? 'mp3' : $extension;
                $extension = preg_replace('/[^a-z0-9]/i', '', $extension) ?: 'webm';

                $binary = base64_decode($matches[2], true);
                return $binary !== false ? [$binary, $extension] : null;
            }

            $binary = base64_decode($data, true);
            return $binary !== false ? [$binary, 'webm'] : null;
        }

        return null;
    }

    private function buildPreviewPayload(array $analysis, array $alignment, string $expected, string $heard): array
    {
        $overall = $analysis['overall_score'] ?? [];
        $ai = $analysis['ai_feedback'] ?? [];

        $ruleDefinitions = [
            'madd_analysis' => ['label' => 'Madd (Elongation)', 'icon' => 'fa-water'],
            'idgham_bila_ghunnah_analysis' => ['label' => 'Idgham Bila Ghunnah', 'icon' => 'fa-wave-square'],
            'idgham_bi_ghunnah_analysis' => ['label' => 'Idgham Bi Ghunnah', 'icon' => 'fa-water'],
        ];

        $rules = [];
        foreach ($ruleDefinitions as $key => $definition) {
            $rule = $analysis[$key] ?? null;
            if (!is_array($rule)) {
                continue;
            }

            $applicable = !empty($rule['rule_applicable']);
            $rules[] = [
                'key' => $key,
                'label' => $definition['label'],
                'icon' => $definition['icon'],
                'applicable' => $applicable,
                'percentage' => $applicable ? round((float) ($rule['percentage'] ?? 0)) : null,
                'summary' => $rule['rule_feedback'] ?? ($applicable ? '' : 'Not present in this passage.'),
                'issues' => array_slice((array) ($rule['issues'] ?? []), 0, 4),
            ];
        }

        return [
            'score' => isset($overall['score']) ? (int) round((float) $overall['score']) : null,
            'word_accuracy' => isset($overall['word_accuracy']) ? (int) round((float) $overall['word_accuracy']) : null,
            'grade' => $overall['grade'] ?? null,
            'feedback' => $overall['feedback'] ?? null,
            'expected' => $expected,
            'heard' => $heard,
            'alignment' => $alignment,
            'rules' => $rules,
            'ai_feedback' => [
                'summary' => $ai['summary'] ?? null,
                'improvements' => array_values((array) ($ai['improvements'] ?? [])),
                'next_steps' => $ai['next_steps'] ?? null,
            ],
            'duration' => isset($analysis['audio_duration']) ? round((float) $analysis['audio_duration'], 1) : null,
        ];
    }

    private function readPreview($token, int $userId, int $assignmentId): ?array
    {
        $token = (string) $token;
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
            return null;
        }

        $metaPath = storage_path('app/previews/' . $token . '.json');
        if (!is_file($metaPath)) {
            return null;
        }

        $meta = json_decode((string) file_get_contents($metaPath), true);
        if (!is_array($meta)) {
            return null;
        }

        if ((int) ($meta['user_id'] ?? 0) !== $userId || (int) ($meta['assignment_id'] ?? 0) !== $assignmentId) {
            return null;
        }

        if ((int) ($meta['created_at'] ?? 0) < time() - 6 * 3600) {
            $this->discardPreview($token, (string) ($meta['extension'] ?? 'webm'));
            return null;
        }

        $audioFullPath = storage_path('app/public/' . (string) ($meta['audio_path'] ?? ''));
        if (!is_file($audioFullPath)) {
            return null;
        }

        $meta['token'] = $token;
        $meta['audio_full_path'] = $audioFullPath;
        return $meta;
    }

    private function discardPreview($token, $extension): void
    {
        $token = (string) $token;
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
            return;
        }

        $extension = preg_replace('/[^a-z0-9]/i', '', (string) $extension) ?: 'webm';

        @unlink(storage_path('app/previews/' . $token . '.json'));
        @unlink(storage_path('app/public/previews/' . $token . '.' . $extension));
        @unlink(storage_path('app/public/previews/' . $token . '_converted.wav'));
    }

    private function cleanupPreviewCache(): void
    {
        $metaFiles = glob(storage_path('app/previews/*.json')) ?: [];
        $expiredBefore = time() - 6 * 3600;

        foreach ($metaFiles as $metaFile) {
            if (@filemtime($metaFile) >= $expiredBefore) {
                continue;
            }

            $token = basename($metaFile, '.json');
            $meta = json_decode((string) @file_get_contents($metaFile), true);
            $extension = is_array($meta) ? (string) ($meta['extension'] ?? 'webm') : 'webm';
            $this->discardPreview($token, $extension);
        }
    }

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

            $selectedVerse = $verses[array_rand($verses)];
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
        try {
            \Log::info('=== Practice Submission Started ===');
            \Log::info('Has recorded_audio: ' . ($request->has('recorded_audio') ? 'Yes' : 'No'));
            \Log::info('Has audio_file: ' . ($request->hasFile('audio_file') ? 'Yes' : 'No'));
            
            $validated = $request->validate([
                'audio_file' => 'nullable|file|max:10240',
                'recorded_audio' => 'nullable|string',
                'surah_number' => 'required|integer',
                'ayah_number' => 'required|integer',
                'expected_text' => 'required|string',
                'reference_audio_url' => 'nullable|url',
                'tajweed_text' => 'nullable|string',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Validation failed: ' . json_encode($e->errors()));
            return response()->json([
                'success' => false,
                'message' => 'Validation failed: ' . json_encode($e->errors()),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Practice submission error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }

        try {
            $audioPath = null;
            
            // Handle live recording (base64 audio data)
            if ($request->has('recorded_audio') && !empty($request->recorded_audio)) {
                $audioData = $request->recorded_audio;
                
                \Log::info('Processing practice live recording (base64)');
                \Log::info('Audio data prefix: ' . substr($audioData, 0, 50));
                
                // Extract the base64 encoded binary data - handles codecs parameter
                if (preg_match('/^data:audio\/([^;,]+)(?:;codecs=[^;,]+)?;base64,(.+)$/', $audioData, $matches)) {
                    $extension = $matches[1];
                    $data = base64_decode($matches[2]);
                    
                    \Log::info('Audio format detected: ' . $extension . ', Data size: ' . strlen($data) . ' bytes');
                    
                    if ($extension === 'webm') {
                        $extension = 'webm'; // Keep as webm
                    }
                    
                    $filename = time() . '_' . uniqid() . '.' . $extension;
                    $destinationPath = storage_path('app/public/practice_recordings');
                    
                    if (!file_exists($destinationPath)) {
                        mkdir($destinationPath, 0755, true);
                    }
                    
                    $fullPath = $destinationPath . '/' . $filename;
                    
                    if (file_put_contents($fullPath, $data)) {
                        $audioPath = 'practice_recordings/' . $filename;
                        \Log::info('[OK] Practice recording saved: ' . $audioPath);
                    } else {
                        \Log::error('Failed to save practice recording');
                    }
                } else {
                    \Log::error('Invalid audio data format from practice recording');
                    \Log::error('Expected format: data:audio/TYPE;base64,DATA');
                    \Log::error('Received format: ' . substr($audioData, 0, 100));
                }
            }
            // Handle uploaded audio file (Blob via FormData)
            elseif ($request->hasFile('audio_file')) {
                \Log::info('Processing uploaded audio file');
                
                $file = $request->file('audio_file');
                \Log::info('File original name: ' . $file->getClientOriginalName());
                \Log::info('File size: ' . $file->getSize() . ' bytes');
                \Log::info('File mime type: ' . $file->getMimeType());
                \Log::info('File extension: ' . $file->getClientOriginalExtension());
                \Log::info('File is valid: ' . ($file->isValid() ? 'Yes' : 'No'));
                \Log::info('File temp path: ' . $file->getPathname());
                
                if ($file->isValid() && $file->getSize() > 0) {
                    // Manual file save to avoid path issues
                    $extension = $file->getClientOriginalExtension() ?: 'webm';
                    $filename = time() . '_' . uniqid() . '.' . $extension;
                    $destinationPath = storage_path('app/public/practice_recordings');
                    
                    if (!file_exists($destinationPath)) {
                        mkdir($destinationPath, 0755, true);
                        \Log::info('Created directory: ' . $destinationPath);
                    }
                    
                    $fullPath = $destinationPath . '/' . $filename;
                    
                    if ($file->move($destinationPath, $filename)) {
                        $audioPath = 'practice_recordings/' . $filename;
                        \Log::info('[OK] Audio file stored: ' . $audioPath);
                    } else {
                        \Log::error('Failed to move uploaded file');
                    }
                } else {
                    \Log::error('File is invalid or empty');
                }
            }
            
            if (!$audioPath) {
                \Log::error('No valid audio file - audioPath is null');
                throw new \Exception('No audio file provided or file upload failed');
            }
            
            \Log::info('Audio path ready: ' . $audioPath);

            // Call Python analyzer for proper Tajweed analysis
            $fullAudioPath = storage_path('app/public/' . $audioPath);
            
            // Download reference audio if provided
            $referenceAudioPath = null;
            if ($request->has('reference_audio_url') && !empty($request->reference_audio_url)) {
                try {
                    \Log::info('Downloading reference audio from: ' . $request->reference_audio_url);
                    
                    $referenceUrl = $request->reference_audio_url;
                    $referenceContent = file_get_contents($referenceUrl);
                    
                    if ($referenceContent !== false) {
                        $referenceFilename = 'ref_' . time() . '_' . uniqid() . '.mp3';
                        $referencePath = storage_path('app/public/practice_recordings/' . $referenceFilename);
                        
                        if (file_put_contents($referencePath, $referenceContent)) {
                            $referenceAudioPath = $referencePath;
                            \Log::info('[OK] Reference audio downloaded: ' . $referenceAudioPath);
                        }
                    }
                } catch (\Exception $e) {
                    \Log::warning('Failed to download reference audio: ' . $e->getMessage());
                }
            }
            
            try {
                \Log::info('Starting Tajweed analysis for practice session');
                \Log::info('Audio file: ' . $fullAudioPath);
                \Log::info('Expected text: ' . substr($request->expected_text, 0, 50));
                \Log::info('Reference audio: ' . ($referenceAudioPath ? 'Yes' : 'No'));

                // The local Whisper analyzer can take longer than PHP's default
                // request limit on the first run while its model is loaded.
                set_time_limit(180);
                
                // Run Python analyzer with reference audio
                $pythonCmd = $this->getPythonCommand();
                $analyzerPath = base_path('python/tajweed_analyzer.py');
                
                // Pass the key through proc_open's environment instead of prefixing
                // the command. The latter is not valid command syntax on Windows.
                $openaiKey = config('services.openai.api_key');
                $processEnv = getenv();
                if ($openaiKey) {
                    $processEnv['OPENAI_API_KEY'] = $openaiKey;
                    \Log::info('OpenAI API key configured: Yes');
                } else {
                    \Log::warning('OpenAI API key not configured - AI feedback will be unavailable');
                }
                $openaiBaseUrl = config('services.openai.base_url');
                if ($openaiBaseUrl) {
                    $processEnv['OPENAI_BASE_URL'] = $openaiBaseUrl;
                }
                $openaiModel = config('services.openai.model');
                if ($openaiModel) {
                    $processEnv['OPENAI_MODEL'] = $openaiModel;
                }
                
                $command = sprintf(
                    '%s %s %s %s',
                    escapeshellarg($pythonCmd),
                    escapeshellarg($analyzerPath),
                    escapeshellarg($fullAudioPath),
                    escapeshellarg($request->expected_text)
                );
                
                // Add reference audio if available
                if ($referenceAudioPath) {
                    $command .= ' --reference=' . escapeshellarg($referenceAudioPath);
                }

                // Pass tajweed-colored HTML so Python can detect rules from the markup.
                $tajweedText = $request->input('tajweed_text', '');
                if (!empty($tajweedText)) {
                    $command .= ' --tajweed=' . escapeshellarg($tajweedText);
                }
                
                \Log::info('Executing Python command: ' . $command);
                
                // Use proc_open for better output control
                $descriptorspec = [
                    0 => ["pipe", "r"],
                    1 => ["pipe", "w"],
                    2 => ["pipe", "w"]
                ];
                
                $process = proc_open($command, $descriptorspec, $pipes, null, $processEnv);
                
                if (is_resource($process)) {
                    fclose($pipes[0]);
                    $output = stream_get_contents($pipes[1]);
                    $errors = stream_get_contents($pipes[2]);
                    fclose($pipes[1]);
                    fclose($pipes[2]);
                    $exitCode = proc_close($process);
                    
                    if (!empty($errors)) {
                        \Log::warning('Python stderr: ' . $errors);
                    }
                    \Log::info('Python exit code: ' . $exitCode);
                } else {
                    throw new \Exception('Failed to execute Python process');
                }
                
                \Log::info('Python output: ' . $output);
                \Log::info('Python output length: ' . strlen($output));
                
                // Check if output is empty
                if (empty(trim($output))) {
                    throw new \Exception('Python returned empty output');
                }
                
                $analysisResult = json_decode($output, true);
                
                if (json_last_error() !== JSON_ERROR_NONE) {
                    \Log::error('JSON parsing failed: ' . json_last_error_msg());
                    \Log::error('Raw output (first 500 chars): ' . substr($output, 0, 500));
                    throw new \Exception('Failed to parse Python analysis output');
                }
                
                // Check if audio was detected as silent / empty
                if (!empty($analysisResult['is_silent'])) {
                    \Log::warning('Silent audio detected: ' . ($analysisResult['error'] ?? 'No audio content'));
                    return response()->json([
                        'success' => false,
                        'message' => 'No audio was detected in your recording. Please check your microphone and try again.',
                    ], 422);
                }

                // Check if there's an error in the analysis result
                if (isset($analysisResult['error'])) {
                    \Log::error('Python analysis error: ' . $analysisResult['error']);
                    if (isset($analysisResult['traceback'])) {
                        \Log::error('Python traceback: ' . $analysisResult['traceback']);
                    }
                    throw new \Exception('Python analysis failed: ' . $analysisResult['error']);
                }
                
                // Use the overall_score from Python analyzer
                $overallScore = isset($analysisResult['overall_score']['score']) 
                    ? round($analysisResult['overall_score']['score']) 
                    : 0;
                
                // Get individual scores from analysis
                $maddScore = $analysisResult['madd_analysis']['percentage'] ?? 0;
                $noonSakinScore = $analysisResult['noon_sakin_analysis']['percentage'] ?? 0;
                
                // If overall score is 0, try calculating from individual scores
                // A genuine zero from speech recognition must stay zero; only use the
                // acoustic fallback when no transcription was available at all.
                
                // Use AI feedback if available, otherwise use overall_score feedback from Python
                $feedback = '';
                if (isset($analysisResult['ai_feedback']['summary'])) {
                    $feedback = $analysisResult['ai_feedback']['summary'];
                } elseif (isset($analysisResult['overall_score']['feedback'])) {
                    $feedback = $analysisResult['overall_score']['feedback'];
                } else {
                    // Fallback to generic feedback only if Python provides nothing
                    if ($overallScore >= 90) {
                        $feedback = 'Excellent recitation! Your Tajweed is very strong. Keep up the great work!';
                    } elseif ($overallScore >= 80) {
                        $feedback = 'Very good recitation! Minor improvements in elongation and articulation will make it even better.';
                    } elseif ($overallScore >= 70) {
                        $feedback = 'Good effort! Focus on practicing the rules of Madd and proper pronunciation of Makharij.';
                    } else {
                        $feedback = 'Keep practicing! Review the Tajweed rules and listen carefully to the reference audio.';
                    }
                }
                
                $formattedAnalysis = [
                    'accuracy_score' => $overallScore,
                    'details' => [
                        'pronunciation' => $analysisResult['overall_score']['pronunciation_accuracy'] ?? $overallScore,
                        'reference_similarity' => $analysisResult['overall_score']['reference_similarity'] ?? $overallScore,
                        'tajweed_rules' => $analysisResult['overall_score']['tajweed_rules_score'] ?? $maddScore,
                    ],
                    'feedback' => $feedback,
                    'python_analysis' => $analysisResult,
                ];
                
                \Log::info('Practice analysis completed: ' . $overallScore . '%');
                
            } catch (\Exception $e) {
                \Log::error('Python analysis failed: ' . $e->getMessage());
                
                throw new \RuntimeException(
                    'Audio analysis is unavailable. Please try again after the analyzer is repaired.'
                );
            }

            // Store practice record in database
            $practiceId = \DB::table('practice_sessions')->insertGetId([
                'student_id' => Auth::id(),
                'surah_number' => $request->surah_number,
                'ayah_number' => $request->ayah_number,
                'audio_path' => basename($audioPath),
                'accuracy_score' => $formattedAnalysis['accuracy_score'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // Log practice errors for progress tracking (simplified)
            $this->logPracticeErrors($practiceId, $formattedAnalysis);

            return response()->json([
                'success' => true,
                'message' => 'Recording analyzed successfully!',
                'audio_path' => $audioPath,
                'analysis' => $formattedAnalysis,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error analyzing recording: ' . $e->getMessage(),
            ], 500);
        }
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
    private function analyzeTajweed($audioPath, $transcription, $surah, $startVerse, $endVerse)
    {
        $fullPath = storage_path('app/public/' . $audioPath);
        
        if (!file_exists($fullPath)) {
            throw new \Exception('Audio file not found for Tajweed analysis: ' . $fullPath);
        }

        // Get correct Quranic text from Qurancdn
        $correctText = $this->getQuranText($surah, $startVerse, $endVerse);
        
        // Get tajweed-colored text for display
        $tajweedText = $this->getQuranTajweedText($surah, $startVerse, $endVerse);
        
        // Get reference audio URLs
        $referenceAudioUrls = $this->getQuranAudioUrls($surah, $startVerse, $endVerse);
        
        // Get first reference audio URL for comparison
        $firstReferenceUrl = !empty($referenceAudioUrls) && isset($referenceAudioUrls[0]['url']) 
            ? $referenceAudioUrls[0]['url'] 
            : null;
        
        \Log::info('Expected Quranic text for analysis: ' . $correctText);
        \Log::info('Tajweed-colored text: ' . $tajweedText);
        \Log::info('Reference audio URL: ' . ($firstReferenceUrl ?? 'none'));
        
        // Run Python audio analysis with expected text AND reference audio
        $audioAnalysis = $this->runPythonAudioAnalysis($fullPath, $correctText, $firstReferenceUrl);
        
        \Log::info('Audio analysis result: ' . json_encode($audioAnalysis));
        
        // Calculate text accuracy if whisper transcription is available
        $textAccuracy = 0;
        if (isset($audioAnalysis['whisper_transcription']) && !empty($audioAnalysis['whisper_transcription'])) {
            $similarity = 0;
            similar_text(
                $this->normalizeArabicText($correctText),
                $this->normalizeArabicText($audioAnalysis['whisper_transcription']),
                $similarity
            );
            $textAccuracy = round($similarity, 2);
            \Log::info('Text accuracy calculated: ' . $textAccuracy . '%');
        }
        
        // Use Python analysis directly (it now handles all 3 rules)
        $result = [
            'audio_file' => $audioPath,
            'duration' => $audioAnalysis['duration'] ?? 0,
            'expected_text' => $correctText,
            'tajweed_text' => $tajweedText, // Colored text with tajweed markers
            'reference_audio' => $referenceAudioUrls, // Reference recitation URLs
            'transcribed_text' => $transcription,
            'text_accuracy' => $textAccuracy,
            'whisper_transcription' => $audioAnalysis['whisper_transcription'] ?? null, // Tarteel Whisper output
            'rules_detected' => $audioAnalysis['rules_detected'] ?? [
                'madd' => true,
                'idgham_bila_ghunnah' => true,
                'idgham_bi_ghunnah' => true,
            ],
            'madd_analysis' => $audioAnalysis['madd_analysis'] ?? [
                'total_elongations' => 0,
                'correct_elongations' => 0,
                'percentage' => 0,
                'issues' => []
            ],
            'idgham_bila_ghunnah_analysis' => $audioAnalysis['idgham_bila_ghunnah_analysis'] ?? [
                'total_occurrences' => 0,
                'correct_pronunciation' => 0,
                'percentage' => 0,
                'issues' => []
            ],
            'idgham_bi_ghunnah_analysis' => $audioAnalysis['idgham_bi_ghunnah_analysis'] ?? [
                'total_occurrences' => 0,
                'correct_pronunciation' => 0,
                'percentage' => 0,
                'issues' => []
            ],
            'overall_score' => $audioAnalysis['overall_score'] ?? [
                'score' => 0,
                'grade' => 'Needs Improvement',
                'feedback' => 'Analysis could not be completed'
            ],
            'ai_feedback' => $audioAnalysis['ai_feedback'] ?? null, // OpenAI generated feedback
        ];
        
        // Old noon_sakin_analysis for backward compatibility (map from new structure)
        $result['noon_sakin_analysis'] = [
            'total_occurrences' => 
                ($audioAnalysis['idgham_bila_ghunnah_analysis']['total_occurrences'] ?? 0) +
                ($audioAnalysis['idgham_bi_ghunnah_analysis']['total_occurrences'] ?? 0),
            'correct_pronunciation' => 
                ($audioAnalysis['idgham_bila_ghunnah_analysis']['correct_pronunciation'] ?? 0) +
                ($audioAnalysis['idgham_bi_ghunnah_analysis']['correct_pronunciation'] ?? 0),
            'issues' => array_merge(
                $audioAnalysis['idgham_bila_ghunnah_analysis']['issues'] ?? [],
                $audioAnalysis['idgham_bi_ghunnah_analysis']['issues'] ?? []
            ),
            'percentage' => round((
                ($audioAnalysis['idgham_bila_ghunnah_analysis']['percentage'] ?? 0) +
                ($audioAnalysis['idgham_bi_ghunnah_analysis']['percentage'] ?? 0)
            ) / 2, 2),
        ];
        
        return $result;
    }
    
    /**
     * Fetch a verse range from Qurancdn and normalize it for UI and analysis.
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
    private function getQuranText($surah, $startVerse, $endVerse)
    {
        $verseData = $this->fetchQuranVerseRange($surah, $startVerse, $endVerse);

        return $verseData['arabic_plain'] ?? '';
    }
    
    /**
     * Get tajweed-formatted Quran text for display.
     */
    private function getQuranTajweedText($surah, $startVerse, $endVerse)
    {
        $verseData = $this->fetchQuranVerseRange($surah, $startVerse, $endVerse);

        return $verseData['arabic_html'] ?? '';
    }
    
    /**
     * Get reference audio URLs from quran.com Alafasy source.
     */
    private function getQuranAudioUrls($surah, $startVerse, $endVerse)
    {
        $verseData = $this->fetchQuranVerseRange($surah, $startVerse, $endVerse);

        return $verseData['audio_urls'] ?? [];
    }
    
    /**
     * Download reference audio from a verse audio URL.
     */
    private function downloadReferenceAudio($audioUrl)
    {
        // Create temp directory if doesn't exist
        $tempDir = storage_path('app/temp_reference_audio');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        
        // Generate unique filename
        $filename = 'ref_' . md5($audioUrl) . '.mp3';
        $filepath = $tempDir . '/' . $filename;
        
        // Check if already downloaded
        if (file_exists($filepath)) {
            return $filepath;
        }
        
        // Download the audio file
        $audioContent = @file_get_contents($audioUrl);
        if ($audioContent === false) {
            throw new \Exception("Failed to download reference audio from: $audioUrl");
        }
        
        // Save to file
        file_put_contents($filepath, $audioContent);
        
        return $filepath;
    }
    
    /**
     * Get surah number from name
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
    
    /**
     * Run Python audio analysis
     */
    private function runPythonAudioAnalysis($fullPath, $expectedText = '', $referenceAudioUrl = null)
    {
        $pythonScript = base_path('python/tajweed_analyzer.py');
        
        if (!file_exists($pythonScript)) {
            \Log::error('Python script not found: ' . $pythonScript);
            return $this->getDefaultAnalysisResult('Python analyzer not found at: ' . $pythonScript);
        }

        if (!file_exists($fullPath)) {
            \Log::error('Audio file not found: ' . $fullPath);
            return $this->getDefaultAnalysisResult('Audio file not found at: ' . $fullPath);
        }

        \Log::info('=== Python Tajweed Analysis Started ===');
        \Log::info('Audio file: ' . $fullPath);
        \Log::info('File size: ' . filesize($fullPath) . ' bytes');
        \Log::info('Expected text: ' . substr($expectedText, 0, 100) . '...');

        // Download reference audio if URL provided
        $referenceAudioPath = null;
        if ($referenceAudioUrl) {
            try {
                $referenceAudioPath = $this->downloadReferenceAudio($referenceAudioUrl);
                \Log::info('Reference audio downloaded: ' . $referenceAudioPath);
                \Log::info('Reference file size: ' . filesize($referenceAudioPath) . ' bytes');
            } catch (\Exception $e) {
                \Log::warning('Could not download reference audio: ' . $e->getMessage());
            }
        }

        // Pass OpenAI API key via environment variable
        $openaiKey = config('services.openai.api_key', '');
        if (!empty($openaiKey)) {
            putenv("OPENAI_API_KEY=$openaiKey");
            \Log::info('OpenAI API key configured');
        } else {
            \Log::warning('No OpenAI API key found - AI feedback will not be generated');
        }

        $pythonCommand = $this->getPythonCommand();
        \Log::info('Python command: ' . $pythonCommand);
        
        // Test Python availability
        exec($pythonCommand . ' --version 2>&1', $versionOutput, $versionCode);
        \Log::info('Python version check: ' . implode(' ', $versionOutput) . ' (exit code: ' . $versionCode . ')');
        
        // Build command with reference audio if available
        $command = "$pythonCommand \"$pythonScript\" \"$fullPath\" \"$expectedText\"";
        if ($referenceAudioPath && file_exists($referenceAudioPath)) {
            $command .= " --reference=\"$referenceAudioPath\"";
        }
        
        \Log::info('Full command: ' . $command);
        
        try {
            // Use proc_open for better control and timeout handling
            $descriptorspec = [
                0 => ['pipe', 'r'],  // stdin
                1 => ['pipe', 'w'],  // stdout
                2 => ['pipe', 'w']   // stderr
            ];
            
            $process = proc_open($command, $descriptorspec, $pipes);
            
            if (!is_resource($process)) {
                throw new \Exception('Failed to start Python process');
            }
            
            // Close stdin
            fclose($pipes[0]);
            
            // Set non-blocking mode for output streams
            stream_set_blocking($pipes[1], false);
            stream_set_blocking($pipes[2], false);
            
            // Wait for process with timeout (5 minutes for large audio files)
            $timeout = 300;
            $start = time();
            $output = '';
            $error = '';
            
            while (true) {
                $status = proc_get_status($process);
                
                if (!$status['running']) {
                    // Process finished, get remaining output
                    $output .= stream_get_contents($pipes[1]);
                    $error .= stream_get_contents($pipes[2]);
                    break;
                }
                
                // Check timeout
                if (time() - $start > $timeout) {
                    proc_terminate($process);
                    fclose($pipes[1]);
                    fclose($pipes[2]);
                    proc_close($process);
                    throw new \Exception('Python analysis timed out after ' . $timeout . ' seconds');
                }
                
                // Read available output
                $output .= stream_get_contents($pipes[1]);
                $error .= stream_get_contents($pipes[2]);
                
                usleep(100000); // Sleep 0.1 second
            }
            
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exitCode = proc_close($process);
            
            \Log::info('Python exit code: ' . $exitCode);
            \Log::info('Python stdout length: ' . strlen($output));
            \Log::info('Python stderr length: ' . strlen($error));
            
            if (!empty($error)) {
                \Log::error('=== Python STDERR Output ===');
                \Log::error($error);
                
                // Check for common errors
                if (stripos($error, 'ModuleNotFoundError') !== false || stripos($error, 'No module named') !== false) {
                    \Log::error('Missing Python dependencies detected!');
                    return $this->getDefaultAnalysisResult('Missing Python dependencies. Please install requirements.txt. Error: ' . substr($error, 0, 200));
                }
                
                if (stripos($error, 'ImportError') !== false) {
                    \Log::error('Python import error detected!');
                    return $this->getDefaultAnalysisResult('Python import error. Check dependencies. Error: ' . substr($error, 0, 200));
                }
                
                if (stripos($error, 'FileNotFoundError') !== false) {
                    \Log::error('File not found in Python script!');
                    return $this->getDefaultAnalysisResult('File error in analyzer. Error: ' . substr($error, 0, 200));
                }
            }
            
            if (!empty($output)) {
                \Log::info('=== Python STDOUT Output (first 500 chars) ===');
                \Log::info(substr($output, 0, 500));
                
                $result = json_decode($output, true);
                
                if (json_last_error() === JSON_ERROR_NONE) {
                    if (isset($result['error'])) {
                        \Log::error('Python analysis reported error: ' . $result['error']);
                        return $this->getDefaultAnalysisResult('Analysis error: ' . $result['error']);
                    }
                    
                    \Log::info('=== Python Analysis Successful ===');
                    \Log::info('Score: ' . ($result['overall_score']['score'] ?? 'N/A'));
                    \Log::info('Has AI feedback: ' . (isset($result['ai_feedback']) ? 'Yes' : 'No'));
                    
                    // Successful analysis
                    return $result;
                } else {
                    \Log::error('Failed to parse JSON from Python: ' . json_last_error_msg());
                    \Log::error('Output (first 1000 chars): ' . substr($output, 0, 1000));
                    \Log::error('Output (last 500 chars): ' . substr($output, -500));
                    return $this->getDefaultAnalysisResult('Failed to parse analysis results. JSON error: ' . json_last_error_msg());
                }
            } else {
                \Log::error('=== No Output from Python Script ===');
                \Log::error('Exit code: ' . $exitCode);
                \Log::error('Stderr: ' . substr($error, 0, 500));
                
                // Provide more specific error message
                $errorMsg = 'No output from analysis script.';
                if ($exitCode !== 0) {
                    $errorMsg .= ' Exit code: ' . $exitCode;
                }
                if (!empty($error)) {
                    $errorMsg .= ' Error: ' . substr($error, 0, 100);
                }
                
                return $this->getDefaultAnalysisResult($errorMsg);
            }
            
        } catch (\Exception $e) {
            \Log::error('=== Python Analysis Exception ===');
            \Log::error('Message: ' . $e->getMessage());
            \Log::error('File: ' . $e->getFile() . ':' . $e->getLine());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return $this->getDefaultAnalysisResult('Analysis failed: ' . $e->getMessage());
        } finally {
            \Log::info('=== Python Tajweed Analysis Completed ===');
        }
    }
    
    /**
     * Get default analysis result structure for error cases
     */
    private function getDefaultAnalysisResult($message = 'Audio analysis completed. Please ensure proper Tajweed rules are applied.')
    {
        return [
            'duration' => 0,
            'madd_analysis' => [
                'total_elongations' => 0,
                'correct_elongations' => 0,
                'percentage' => 100,
                'issues' => [],
                'details' => [['note' => 'No clear Madd elongations detected in this recitation']]
            ],
            'idgham_bila_ghunnah_analysis' => [
                'total_occurrences' => 0,
                'correct_pronunciation' => 0,
                'percentage' => 100,
                'issues' => [],
                'details' => [['note' => 'No clear Idgham Bila Ghunnah occurrences detected']]
            ],
            'idgham_bi_ghunnah_analysis' => [
                'total_occurrences' => 0,
                'correct_pronunciation' => 0,
                'percentage' => 100,
                'issues' => [],
                'details' => [['note' => 'No clear Idgham Bi Ghunnah occurrences detected']]
            ],
            'overall_score' => [
                'score' => 75.0,
                'grade' => 'Good',
                'feedback' => $message
            ]
        ];
    }
    
    /**
     * Compare transcribed text with correct Quranic text
     */
    private function compareQuranText($transcribed, $correct)
    {
        // Remove diacritics and normalize
        $transcribedClean = $this->normalizeArabicText($transcribed);
        $correctClean = $this->normalizeArabicText($correct);
        
        // Calculate text accuracy using similar_text
        $similarity = 0;
        similar_text($correctClean, $transcribedClean, $similarity);
        
        // Split into words
        $transcribedWords = preg_split('/\s+/u', trim($transcribedClean));
        $correctWords = preg_split('/\s+/u', trim($correctClean));
        
        // Find word-level errors
        $errors = [];
        $maxWords = max(count($transcribedWords), count($correctWords));
        
        for ($i = 0; $i < $maxWords; $i++) {
            $expectedWord = $correctWords[$i] ?? '';
            $actualWord = $transcribedWords[$i] ?? '';
            
            if ($expectedWord !== $actualWord) {
                $errors[] = [
                    'position' => $i + 1,
                    'expected' => $expectedWord,
                    'actual' => $actualWord,
                    'type' => empty($actualWord) ? 'missing' : (empty($expectedWord) ? 'extra' : 'incorrect'),
                ];
            }
        }
        
        // Analyze Madd (elongation) - look for specific letters
        $maddLetters = ['╪º', '┘ê', '┘è'];
        $maddCount = 0;
        $maddCorrect = 0;
        $maddIssues = [];
        
        foreach ($correctWords as $index => $word) {
            foreach ($maddLetters as $letter) {
                if (mb_strpos($word, $letter) !== false) {
                    $maddCount++;
                    if (isset($transcribedWords[$index]) && 
                        mb_strpos($transcribedWords[$index], $letter) !== false) {
                        $maddCorrect++;
                    } else {
                        $maddIssues[] = [
                            'word' => $word,
                            'position' => $index + 1,
                            'issue' => 'Madd letter not properly pronounced',
                            'recommendation' => 'Elongate the vowel properly',
                        ];
                    }
                }
            }
        }
        
        // Analyze Noon Sakin (┘å with sukun) and Tanween
        $noonSakinPositions = [];
        $noonSakinCorrect = 0;
        $noonSakinIssues = [];
        
        foreach ($correctWords as $index => $word) {
            // Look for noon with sukun or tanween markers
            if (mb_strpos($word, '┘å') !== false || 
                mb_strpos($word, '┘ï') !== false || 
                mb_strpos($word, '┘î') !== false || 
                mb_strpos($word, '┘ì') !== false) {
                $noonSakinPositions[] = $index;
                
                if (isset($transcribedWords[$index]) && 
                    $transcribedWords[$index] === $correctWords[$index]) {
                    $noonSakinCorrect++;
                } else {
                    $noonSakinIssues[] = [
                        'word' => $word,
                        'position' => $index + 1,
                        'issue' => 'Noon Sakin/Tanween not properly pronounced',
                        'recommendation' => 'Apply correct Noon Sakin rule (Ikhfa, Idgham, Iqlab, or Izhar)',
                    ];
                }
            }
        }
        
        return [
            'accuracy' => round($similarity, 2),
            'errors' => $errors,
            'madd_correct' => $maddCorrect,
            'madd_percentage' => $maddCount > 0 ? round(($maddCorrect / $maddCount) * 100, 2) : 100,
            'madd_issues' => $maddIssues,
            'noon_sakin_positions' => $noonSakinPositions,
            'noon_sakin_correct' => $noonSakinCorrect,
            'noon_sakin_percentage' => count($noonSakinPositions) > 0 ? 
                round(($noonSakinCorrect / count($noonSakinPositions)) * 100, 2) : 100,
            'noon_sakin_issues' => $noonSakinIssues,
        ];
    }
    
    /**
     * Normalize Arabic text for comparison
     */
    private function normalizeArabicText($text)
    {
        $text = html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Remove tajweed markup and HTML wrappers used by verse APIs.
        $text = preg_replace('/<\|[^|]+\|>/u', ' ', $text);
        $text = preg_replace('/<[^>]+>/u', ' ', $text);

        // Keep pause marker for display only, not for scoring.
        $text = str_replace('۝', ' ', $text);

        // Remove diacritics (Harakat)
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u', '', $text);
        // Remove tatweel
        $text = preg_replace('/\x{0640}/u', '', $text);
        // Normalize alif variants
        $text = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $text);
        // Normalize yaa variants
        $text = str_replace(['ى'], 'ي', $text);
        // Remove punctuation and non-Arabic symbols
        $text = preg_replace('/[^\p{Arabic}0-9\s]/u', ' ', $text);
        // Normalize spaces
        $text = preg_replace('/\s+/u', ' ', $text);
        return trim($text);
    }
    
    /**
     * Generate feedback based on analysis
     */
    private function generateFeedback($comparison)
    {
        $feedback = [];
        
        if ($comparison['accuracy'] >= 90) {
            $feedback[] = 'Excellent recitation! Your pronunciation is very accurate.';
        } elseif ($comparison['accuracy'] >= 70) {
            $feedback[] = 'Good recitation with room for improvement.';
        } else {
            $feedback[] = 'Needs more practice. Focus on accurate pronunciation.';
        }
        
        if (!empty($comparison['madd_issues'])) {
            $feedback[] = 'Pay attention to Madd (elongation) rules.';
        }
        
        if (!empty($comparison['noon_sakin_issues'])) {
            $feedback[] = 'Review Noon Sakin and Tanween rules.';
        }
        
        if (!empty($comparison['errors'])) {
            $errorCount = count($comparison['errors']);
            $feedback[] = "Found {$errorCount} word-level " . ($errorCount == 1 ? 'error' : 'errors') . '.';
        }
        
        return implode(' ', $feedback);
    }

    /**
     * Show progress dashboard
     */
    public function progress()
    {
        $progressTracker = new \App\Services\ProgressTracker();
        $userId = Auth::id();
        
        // Get overall progress (last 30 days)
        $overallProgress = $progressTracker->getUserProgress($userId, 30);
        
        // Get daily progress for chart (last 14 days)
        $dailyProgress = $progressTracker->getDailyProgress($userId, 14);
        
        // Get top weaknesses
        $topWeaknesses = $progressTracker->getTopWeaknesses($userId, 5);
        
        // Get improvement trends
        $improvementTrends = $progressTracker->getImprovementTrends($userId);
        
        // Get most improved rules
        $mostImproved = $progressTracker->getMostImproved($userId, 3);
        
        // Get recurring errors
        $recurringErrors = $progressTracker->getRecurringErrors($userId, 3);
        
        return view('students.progress', compact(
            'overallProgress',
            'dailyProgress',
            'topWeaknesses',
            'improvementTrends',
            'mostImproved',
            'recurringErrors'
        ));
    }

    /**
     * Get the appropriate Python command for the system
     */
    private function getPythonCommand()
    {
        // Check for Python path from environment variable (hosting)
        $pythonPath = env('PYTHON_PATH', '');
        
        if ($pythonPath && file_exists($pythonPath)) {
            return $pythonPath;
        }
        
        // Try common Python paths for different environments
        $possiblePaths = [
            'C:\\Users\\moham\\AppData\\Local\\Microsoft\\WindowsApps\\PythonSoftwareFoundation.Python.3.13_qbz5n2kfra8p0\\python.exe', // Windows local
            '/usr/bin/python3',  // Linux
            '/usr/local/bin/python3',  // Linux/Mac
            'python3',  // System PATH
            'python',  // Fallback
        ];
        
        foreach ($possiblePaths as $path) {
            // For system commands (no path separator), just return them
            if (strpos($path, '/') === false && strpos($path, '\\') === false) {
                return $path;
            }
            
            if (file_exists($path)) {
                return $path;
            }
        }
        
        // Ultimate fallback
        return 'python3';
    }

    /**
     * Log Tajweed errors to database for progress tracking
     */
    private function logTajweedErrors($sessionId, $tajweedAnalysis, $sessionType = 'assignment')
    {
        // Determine which FK column to use
        $fkColumn = $sessionType === 'practice' ? 'practice_session_id' : 'assignment_submission_id';
        
        // Log Madd errors
        if (isset($tajweedAnalysis['madd_analysis'])) {
            $maddAnalysis = $tajweedAnalysis['madd_analysis'];
            
            // Log each issue as an error
            foreach ($maddAnalysis['issues'] ?? [] as $issue) {
                \App\Models\TajweedErrorLog::create([
                    $fkColumn => $sessionId,
                    'error_type' => 'madd',
                    'rule_name' => 'Madd Elongation',
                    'timestamp_in_audio' => $issue['time'] ?? null,
                    'severity' => 'moderate',
                    'was_correct' => false,
                    'issue_description' => $issue['issue'] ?? 'Elongation error',
                    'recommendation' => $issue['recommendation'] ?? 'Review Madd rules',
                ]);
            }
            
            // Log correct elongations
            foreach ($maddAnalysis['details'] ?? [] as $detail) {
                if (isset($detail['status']) && $detail['status'] === 'correct') {
                    \App\Models\TajweedErrorLog::create([
                        $fkColumn => $sessionId,
                        'error_type' => 'madd',
                        'rule_name' => 'Madd Elongation',
                        'timestamp_in_audio' => $detail['time'] ?? null,
                        'severity' => 'minor',
                        'was_correct' => true,
                        'issue_description' => $detail['note'] ?? 'Correct elongation',
                        'recommendation' => null,
                    ]);
                }
            }
        }
        
        // Log Noon Sakin errors
        if (isset($tajweedAnalysis['noon_sakin_analysis'])) {
            $noonAnalysis = $tajweedAnalysis['noon_sakin_analysis'];
            
            // Log each issue as an error
            foreach ($noonAnalysis['issues'] ?? [] as $issue) {
                $ruleName = $issue['rule_type'] ?? 'Noon Sakin';
                
                \App\Models\TajweedErrorLog::create([
                    $fkColumn => $sessionId,
                    'error_type' => 'noon_sakin',
                    'rule_name' => $ruleName,
                    'timestamp_in_audio' => $issue['time'] ?? null,
                    'severity' => 'moderate',
                    'was_correct' => false,
                    'issue_description' => $issue['issue'] ?? 'Noon Sakin pronunciation error',
                    'recommendation' => $issue['recommendation'] ?? 'Review Noon Sakin rules',
                ]);
            }
            
            // Log correct pronunciations
            foreach ($noonAnalysis['details'] ?? [] as $detail) {
                if (isset($detail['status']) && $detail['status'] === 'correct') {
                    $ruleName = $detail['rule_type'] ?? 'Noon Sakin';
                    
                    \App\Models\TajweedErrorLog::create([
                        $fkColumn => $sessionId,
                        'error_type' => 'noon_sakin',
                        'rule_name' => $ruleName,
                        'timestamp_in_audio' => $detail['time'] ?? null,
                        'severity' => 'minor',
                        'was_correct' => true,
                        'issue_description' => $detail['note'] ?? 'Correct pronunciation',
                        'recommendation' => null,
                    ]);
                }
            }
        }
        
        \Log::info('Logged ' . count($tajweedAnalysis['madd_analysis']['issues'] ?? []) . 
                   ' Madd errors and ' . count($tajweedAnalysis['noon_sakin_analysis']['issues'] ?? []) . 
                   ' Noon Sakin errors to database');
    }

    /**
     * Log practice errors for progress tracking (simplified version for practice sessions)
     */
    private function logPracticeErrors($sessionId, $practiceAnalysis)
    {
        $details = $practiceAnalysis['details'] ?? [];
        $rulePassThreshold = 80;
        
        // Log Madd errors based on tajweed_rules score
        $maddScore = $details['tajweed_rules'] ?? null;
        if (is_numeric($maddScore) && (float) $maddScore < $rulePassThreshold) {
            \App\Models\TajweedErrorLog::create([
                'practice_session_id' => $sessionId,
                'error_type' => 'madd',
                'rule_name' => 'Madd Elongation',
                'timestamp_in_audio' => null,
                'severity' => (float) $maddScore < 70 ? 'major' : 'moderate',
                'was_correct' => false,
                'issue_description' => 'Elongation accuracy: ' . $maddScore . '%',
                'recommendation' => 'Practice Madd elongation rules',
            ]);
        } elseif (is_numeric($maddScore)) {
            \App\Models\TajweedErrorLog::create([
                'practice_session_id' => $sessionId,
                'error_type' => 'madd',
                'rule_name' => 'Madd Elongation',
                'timestamp_in_audio' => null,
                'severity' => 'minor',
                'was_correct' => true,
                'issue_description' => 'Good elongation accuracy',
                'recommendation' => null,
            ]);
        }
        
        // Log Makharij (Noon Sakin) errors
        $makharijScore = $details['makharij'] ?? null;
        if (is_numeric($makharijScore) && (float) $makharijScore < $rulePassThreshold) {
            \App\Models\TajweedErrorLog::create([
                'practice_session_id' => $sessionId,
                'error_type' => 'noon_sakin',
                'rule_name' => 'Makharij',
                'timestamp_in_audio' => null,
                'severity' => (float) $makharijScore < 70 ? 'major' : 'moderate',
                'was_correct' => false,
                'issue_description' => 'Makharij accuracy: ' . $makharijScore . '%',
                'recommendation' => 'Practice proper articulation points',
            ]);
        } elseif (is_numeric($makharijScore)) {
            \App\Models\TajweedErrorLog::create([
                'practice_session_id' => $sessionId,
                'error_type' => 'noon_sakin',
                'rule_name' => 'Makharij',
                'timestamp_in_audio' => null,
                'severity' => 'minor',
                'was_correct' => true,
                'issue_description' => 'Good makharij accuracy',
                'recommendation' => null,
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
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
