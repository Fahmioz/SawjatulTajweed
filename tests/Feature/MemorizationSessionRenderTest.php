<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class MemorizationSessionRenderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
    }

    public function test_memorization_session_page_renders_post_ayah_check_ui(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), '/chapters/')) {
                return Http::response([
                    'chapter' => [
                        'id' => 112,
                        'name_arabic' => 'الإخلاص',
                        'name_simple' => 'Al-Ikhlas',
                        'verses_count' => 4,
                    ],
                ]);
            }

            return Http::response([
                'verses' => [
                    ['verse_key' => '112:1', 'text_uthmani' => 'قُلْ هُوَ ٱللَّهُ أَحَدٌ'],
                    ['verse_key' => '112:2', 'text_uthmani' => 'ٱللَّهُ ٱلصَّمَدُ'],
                ],
            ]);
        });

        $student = new User();
        $student->setAttribute('id', 2);

        $response = $this->actingAs($student)->get('/student/memorization/112/start');

        $response->assertOk();
        $response->assertSee('id="scr-check"', false);
        $response->assertSee('id="btn-begin" onclick="startSession()" disabled', false);
        $response->assertSee('id="chk-retry" onclick="retryAyahFromCheck()" hidden', false);
        $response->assertSee('Retry Ayah', false);
        $response->assertSee('id="chk-continue" onclick="continueAfterCheck()" disabled', false);
        $response->assertSee('retryAyahFromCheck', false);
        $response->assertSee('id="ms-pron-status"', false);
        $response->assertSee('id="success-pronunciation-note"', false);
        $response->assertSee('memorization-pronunciation', false);
        $response->assertSee('Post-ayah check', false);
        $response->assertSee('Unverified practice signal', false);
        $response->assertSee('beginPostAyahCheck', false);
        $response->assertSee('setBeginEnabled', false);
        $response->assertSee("if (isClean || isSilentUnavailable)", false);
    }
}
