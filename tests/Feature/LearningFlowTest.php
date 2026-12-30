<?php

namespace Tests\Feature;

use App\Models\LearningProgress;
use App\Models\LearningSession;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LearningFlowTest extends TestCase
{
    private User $user;

    private array $ids;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->student();
        $this->actingAs($this->user);
        $this->ids = [$this->word('attack')->id, $this->word('run')->id];
    }

    private const STORY = ['story' => 'A dog [[run|ran]] home. A cat [[attack|attacked]] it.', 'translation' => 'Seekor anjing lari.'];

    private function start(): LearningSession
    {
        foreach ($this->ids as $id) {
            $this->postJson("/keranjang/$id")->assertOk();
        }
        $this->post('/belajar', ['sumber' => 'keranjangPelajari'])->assertRedirect();

        return LearningSession::latest('id')->first();
    }

    private function cowriteSession(array $answers = ['run', 'attack']): LearningSession
    {
        $session = $this->start();
        $this->fakeAi(self::STORY);
        $this->post("/belajar/$session->id/cerita", ['judul' => 'liburan']);
        $this->post("/belajar/$session->id/kunci");
        $this->post("/belajar/$session->id/cloze", ['jawaban' => $answers]);
        $this->post("/belajar/$session->id/cloze", ['jawaban' => $answers, 'lanjut' => 1]);
        $session->refresh();
        $this->assertSame('coWrite', $session->current_phase);

        return $session;
    }

    private function reply(array $words, string $aiTurn = 'The sky turned dark.', bool $error = false): array
    {
        return ['wordsUsedCorrectly' => $words, 'hasError' => $error, 'feedback' => 'Umpan balik.', 'aiTurn' => $aiTurn];
    }

    private function turn(LearningSession $session, string $text)
    {
        $response = $this->postJson("/belajar/$session->id/giliran", ['teks' => $text]);
        $session->refresh();

        return $response;
    }

    private function mastery(string $word): ?string
    {
        return LearningProgress::where('user_id', $this->user->id)->whereRelation('word', 'word', $word)->value('mastery_status');
    }

    public function test_alur_penuh_sampai_mastered(): void
    {
        $session = $this->cowriteSession();
        $this->assertSame('difficult', $this->mastery('run'));

        $this->fakeAi($this->reply(['run']));
        $this->turn($session, 'I run to school.')->assertOk();
        $this->fakeAi($this->reply(['attacked']));
        $this->turn($session, 'Yesterday a monster attack the village.')->assertOk();
        // Siswa menghabiskan kata terakhir: tidak ada balasan AI lagi.
        $this->assertSame(['siswa', 'ai', 'siswa'], array_column($session->transcript, 'sender'));

        $this->post("/belajar/$session->id/selesai");
        $this->assertSame('selesai', $session->refresh()->current_phase);
        $this->assertSame('mastered', $this->mastery('run'));
        $this->assertSame('mastered', $this->mastery('attack'));
        foreach (["/belajar/$session->id", '/riwayat', '/riwayat?tab=sesi', "/riwayat/sesi/$session->id"] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_salah_di_cloze_tidak_naik_dan_mastered_tidak_turun(): void
    {
        $session = $this->cowriteSession(['attack', 'run']);
        $this->assertSame(['run' => false, 'attack' => false], $session->cloze_result);
        LearningProgress::whereRelation('word', 'word', 'run')->update(['mastery_status' => 'mastered']);
        $this->fakeAi($this->reply(['run', 'attack']));
        $this->turn($session, 'Dogs run and attack the thief.');
        $this->post("/belajar/$session->id/selesai");
        $this->assertSame('difficult', $this->mastery('attack'));
        $this->assertSame('mastered', $this->mastery('run'));
    }

    public function test_saran_dan_kalimat_campuran_tidak_dihitung_mandiri(): void
    {
        $session = $this->cowriteSession();
        $this->fakeAi(['suggestion' => 'Try to write: "I run home."']);
        $this->postJson("/belajar/$session->id/saran")->assertOk()->assertSee('I run home.');
        $this->fakeAi($this->reply(['run']));
        $this->turn($session, 'I run home.');
        $this->fakeAi($this->reply(['attack']));
        $this->turn($session, 'aku attack temanku');
        $this->assertTrue($this->aiInput()['studentTurnContainsIndonesian']);
        $this->assertSame(['run', 'attack'], $session->words_used);
        $this->assertSame([], $session->independent_words);
        $this->post("/belajar/$session->id/selesai");
        $this->assertSame('difficult', $this->mastery('run'));
    }

    public function test_tiga_giliran_tanpa_kata_target_membuat_ai_memakai_satu_kata(): void
    {
        $session = $this->cowriteSession();
        foreach ([1, 2] as $n) {
            $this->fakeAi($this->reply([]));
            $this->turn($session, 'It was a good day.');
            $this->assertSame($n, $session->missed_turns);
        }
        // Giliran paksa gagal: balasan biasa dipakai, tidak ada kata yang ditandai.
        $this->fakeAi($this->reply([]), 500);
        $this->turn($session, 'It was a good day.')->assertOk();
        $this->assertSame([3, []], [$session->missed_turns, $session->words_used]);

        $this->fakeAi($this->reply([]), ['aiTurn' => 'A wolf attacked the farm.'], ['aiTurn' => 'A boy ran away fast.']);
        // Kata dipilih acak; salah satu dari dua balasan di atas cocok bila urutannya pas.
        $this->turn($session, 'It was a good day.')->assertOk();
        $this->assertCount(1, $session->words_used);
        $this->assertSame(0, $session->missed_turns);
        $this->assertSame([], $session->independent_words);
    }

    public function test_kata_lepas_ditolak_tanpa_memanggil_ai(): void
    {
        $session = $this->cowriteSession();
        $this->fakeAi();
        $this->turn($session, 'attack, run')->assertStatus(422);
        Http::assertNothingSent();
        $this->assertNull($session->transcript);
    }

    public function test_klaim_model_yang_tidak_sah_tidak_dikreditkan(): void
    {
        $session = $this->cowriteSession();
        $this->fakeAi($this->reply(['run']));
        $this->turn($session, 'She likes the beach.');
        $this->assertSame([], $session->words_used);
        $this->assertStringContainsString('Belum ada kata target', $session->transcript[0]['feedback']);
    }

    public function test_balasan_ai_buruk_diulang_dan_kredit_siswa_tetap(): void
    {
        $session = $this->cowriteSession();
        $this->fakeAi($this->reply(['run'], 'A bear attacked them.'), $this->reply([], 'The rain stopped.'));
        $this->turn($session, 'I run to school.')->assertOk();
        $this->assertSame(['run'], $session->words_used);
        $this->assertSame('The rain stopped.', $session->transcript[1]['text']);

        $before = $session->transcript;
        $this->fakeAi($this->reply([], 'Aku pergi ke pasar.'), $this->reply([], ''));
        $this->turn($session, 'The sun came back.')->assertStatus(502);
        $this->assertSame($before, $session->transcript);
    }

    public function test_cerita_dengan_penanda_salah_diulang_lalu_ditolak(): void
    {
        $session = $this->start();
        $bad = ['story' => 'A dog [[run|ran]] home.', 'translation' => 'x'];
        $this->fakeAi($bad, $bad);
        $this->post("/belajar/$session->id/cerita", ['judul' => 'x'])->assertSessionHas('error');
        $this->assertNull($session->refresh()->story_content);
        $this->assertCount(2, session('keranjang'));

        $this->fakeAi($bad, self::STORY);
        $this->post("/belajar/$session->id/cerita", ['judul' => 'x']);
        $this->assertNotNull($session->refresh()->story_content);
        $this->assertNull(session('keranjang'));
    }

    public function test_cerita_terkunci_setelah_lanjut_dan_jawaban_tidak_bocor(): void
    {
        $session = $this->start();
        $this->fakeAi(['story' => 'A dog [[run|ran]] <b>home</b>. A cat [[attack|attacked]] it.', 'translation' => 'x']);
        $this->post("/belajar/$session->id/cerita", ['judul' => 'x']);
        $this->get("/belajar/$session->id")->assertSee('>ran</a>', false)->assertDontSee('<b>home</b>', false)->assertDontSee('[[');
        $this->post("/belajar/$session->id/kunci");
        $this->get("/belajar/$session->id")->assertDontSee(' ran ')->assertDontSee('>ran<', false)->assertDontSee('attacked')->assertDontSee('[[');
        $this->fakeAi();
        $this->post("/belajar/$session->id/cerita", ['judul' => 'lain']);
        Http::assertNothingSent();
        // Belum bisa lanjut sebelum jawaban pernah diperiksa.
        $this->post("/belajar/$session->id/cloze", ['jawaban' => ['run', 'attack'], 'lanjut' => 1]);
        $this->assertSame('clozeTest', $session->refresh()->current_phase);
    }

    public function test_sesi_orang_lain_tidak_bisa_dibuka(): void
    {
        $session = $this->cowriteSession();
        $this->actingAs($this->student());
        $this->get("/belajar/$session->id")->assertNotFound();
        $this->get("/riwayat/sesi/$session->id")->assertNotFound();
        $this->postJson("/belajar/$session->id/giliran", ['teks' => 'Hello there.'])->assertNotFound();
    }

    public function test_pelajari_kembali_hanya_kata_difficult_milik_sendiri(): void
    {
        $this->cowriteSession();
        LearningProgress::whereRelation('word', 'word', 'run')->update(['mastery_status' => 'mastered']);
        $other = $this->word('jump');
        $this->post('/belajar', ['sumber' => 'pelajariUlangDifficult', 'kata' => [...$this->ids, $other->id]]);
        $this->assertSame(['attack'], LearningSession::latest('id')->first()->targetWords());
    }

    public function test_permintaan_ai_dibatasi_per_akun(): void
    {
        config(['services.ai.per_minute' => 1]);
        $session = $this->cowriteSession();
        $this->postJson("/belajar/$session->id/saran")->assertStatus(429);
    }
}
