<?php

namespace Tests\Feature;

use App\Models\LearningProgress;
use App\Models\LearningSession;
use App\Models\TargetWordSet;
use App\Models\User;
use App\Models\VocabWord;
use Tests\TestCase;

class ImportFirebaseTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = base_path('tests/fixtures/firebase-export.json');
        $this->app->useStoragePath(sys_get_temp_dir().'/vocably-test-'.getmypid());
        $this->word('run', 'berlari');
        $this->word('ability', 'kemampuan', pos: 'noun');
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob(storage_path('app/private/*')));
        parent::tearDown();
    }

    public function test_mode_uji_tidak_menyimpan(): void
    {
        $this->artisan('vocably:impor-firebase', ['file' => $this->file, '--uji' => true])->assertSuccessful();
        $this->assertSame([0, 2], [User::count(), VocabWord::count()]);
    }

    public function test_impor_dan_impor_ulang(): void
    {
        $this->artisan('vocably:impor-firebase', ['file' => $this->file])->assertSuccessful();
        $counts = fn () => [User::count(), VocabWord::count(), TargetWordSet::count(), LearningSession::count(), LearningProgress::count()];
        $this->assertSame([2, 3, 1, 1, 2], $counts());

        $student = User::where('email', 'siti@example.test')->sole();
        $this->assertSame('siswa', $student->role);
        $this->assertTrue(User::where('email', 'guru@example.test')->sole()->isTeacher());
        $this->assertSame('mastered', $student->progress()->whereRelation('word', 'word', 'run')->value('mastery_status'));
        $session = $student->learningSessions()->sole();
        $this->assertSame('2026-09-03 10:00', $session->created_at->format('Y-m-d H:i'));
        $this->assertSame(['run', 'ability'], $session->targetWords());
        $this->assertNull(TargetWordSet::sole()->end_at);
        $this->assertSame(['berlari', 'lari'], VocabWord::where('word', 'run')->sole()->meanings->pluck('translation')->all());

        $files = glob(storage_path('app/private/*.csv'));
        $this->assertSame('0600', substr(sprintf('%o', fileperms($files[0])), -4));
        $line = collect(file($files[0], FILE_IGNORE_NEW_LINES))->first(fn ($row) => str_contains($row, 'siti@'));
        $this->post('/masuk', ['email' => 'siti@example.test', 'password' => str_getcsv($line, escape: '')[2]]);
        $this->assertAuthenticatedAs($student);
        $this->finishTest($student);
        $this->get("/riwayat/sesi/$session->id")->assertOk()->assertSee('liburan');
        $this->get("/belajar/$session->id")->assertOk();

        $this->artisan('vocably:impor-firebase', ['file' => $this->file])->assertSuccessful();
        $this->assertSame([2, 3, 1, 1, 2], $counts());
        $this->assertCount(1, glob(storage_path('app/private/*.csv')));
    }

    public function test_file_lain_ditolak(): void
    {
        $this->artisan('vocably:impor-firebase', ['file' => base_path('composer.json')])->assertFailed();
    }
}
