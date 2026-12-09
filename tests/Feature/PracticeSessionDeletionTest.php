<?php

namespace Tests\Feature;

use App\Models\PracticeSession;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PracticeSessionDeletionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('practice_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('student_id');
            $table->integer('surah_number');
            $table->integer('ayah_number');
            $table->string('audio_path');
            $table->integer('accuracy_score')->nullable();
            $table->json('tajweed_analysis')->nullable();
            $table->timestamps();
        });
    }

    public function test_student_can_delete_their_saved_practice_audio_and_feedback(): void
    {
        Storage::fake('public');
        $student = $this->createStudentUser(1);
        $session = $this->createPracticeSession($student);
        $audioPath = 'practice_recordings/' . $session->audio_path;
        Storage::disk('public')->put($audioPath, 'audio');

        $this->actingAs($student)
            ->deleteJson('/student/practice/' . $session->id)
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('practice_sessions', ['id' => $session->id]);
        Storage::disk('public')->assertMissing($audioPath);
    }

    public function test_student_cannot_delete_another_students_practice_take(): void
    {
        Storage::fake('public');
        $owner = $this->createStudentUser(1);
        $otherStudent = $this->createStudentUser(2);
        $session = $this->createPracticeSession($owner);
        $audioPath = 'practice_recordings/' . $session->audio_path;
        Storage::disk('public')->put($audioPath, 'audio');

        $this->actingAs($otherStudent)
            ->deleteJson('/student/practice/' . $session->id)
            ->assertNotFound();

        $this->assertDatabaseHas('practice_sessions', ['id' => $session->id]);
        Storage::disk('public')->assertExists($audioPath);
    }

    private function createStudentUser(int $id): User
    {
        $student = new User();
        $student->setAttribute('id', $id);
        return $student;
    }

    private function createPracticeSession(User $student): PracticeSession
    {
        return PracticeSession::create([
            'student_id' => $student->id,
            'surah_number' => 54,
            'ayah_number' => 4,
            'audio_path' => uniqid('take-', true) . '.webm',
            'tajweed_analysis' => ['report' => ['status' => 'unavailable']],
        ]);
    }
}
