<?php

namespace Tests\Feature;

use App\Models\ClassTest;
use App\Models\TestAttempt;
use App\Models\User;
use App\Support\TestInstrument;
use Tests\TestCase;

class AssessmentTest extends TestCase
{
    private function siswa(array $data = []): User
    {
        return User::factory()->create($data + ['prodi' => 'AKL', 'kelas' => 'X']);
    }

    private function open(?string $band = 'B1', bool $post = false): void
    {
        $this->actingAs($this->teacher())->put('/guru/tes/AKL/X', ['band' => $band] + ($post ? ['post_open' => 1] : []))->assertSessionHasNoErrors();
    }

    private function work(string $stage): TestAttempt
    {
        $this->post("/tes/$stage")->assertRedirect("/tes/$stage/soal/1");
        foreach (range(1, 20) as $n) {
            $attempt = TestAttempt::where('stage', $stage)->latest('id')->first();
            $this->get("/tes/$stage/soal/$n")->assertOk()->assertSee(TestInstrument::items()[$attempt->items[$n - 1]['id']]['word']);
            $this->post("/tes/$stage/soal/$n", ['jawaban' => $attempt->items[$n - 1]['options'][0]])->assertSessionHasNoErrors();
        }
        $this->get("/tes/$stage/periksa")->assertOk()->assertSee('Selesaikan tes');
        $this->post("/tes/$stage/selesai")->assertRedirect('/belajar');

        return $attempt->refresh();
    }

    public function test_bank_soal_lengkap_dan_tanpa_kunci(): void
    {
        $this->assertSame('d42bf66788783cac3f360bbc6e75e3f8ebeb950473fbec4fa673eac6d64a1d47',
            hash_file('sha256', database_path('data/instrumen_tes_v2.json')));
        foreach (TestInstrument::BANDS as $band) {
            $this->assertCount(20, TestInstrument::shuffled($band));
        }
        foreach (TestInstrument::items() as $item) {
            $this->assertSame(['id', 'band', 'number', 'word', 'pos', 'posLabel', 'options'], array_keys($item));
        }
    }

    public function test_siswa_tidak_bisa_belajar_sebelum_pretest(): void
    {
        $word = $this->word('run');
        $this->actingAs($this->siswa());
        foreach (['/belajar', '/riwayat', '/level/A1', '/keranjang', "/kata/$word->id"] as $url) {
            $this->get($url)->assertRedirect('/tes/pre');
        }
        $this->postJson("/keranjang/$word->id")->assertStatus(409);
        $this->get('/tes/pre')->assertSee('belum dibuka');
        $this->post('/tes/pre')->assertRedirect('/tes/pre');
        $this->get('/tes/post')->assertSee('belum dibuka');
        $this->post('/tes/post');
        $this->assertSame(0, TestAttempt::count());
    }

    public function test_alur_pretest_belajar_posttest(): void
    {
        $student = $this->siswa();
        $this->open('B1');
        $this->actingAs($student)->get('/tes/pre')->assertSee('Mulai tes');
        $pre = $this->work('pre');
        $this->assertSame(['B1', 20], [$pre->band, count($pre->answers)]);
        $this->get('/belajar')->assertOk();
        $this->get('/tes/pre')->assertRedirect('/belajar');
        $this->post('/tes/pre/soal/1', ['jawaban' => 'dont_know']);
        $this->assertSame($pre->answers, $pre->refresh()->answers);

        // Level kelas diganti sesudah pre-test: post-test tetap memakai kata yang sama.
        $this->open('C1', true);
        $this->actingAs($student)->get('/belajar')->assertRedirect('/tes/post');
        $post = $this->work('post');
        $this->assertSame('B1', $post->band);
        $this->assertEqualsCanonicalizing(array_column($pre->items, 'id'), array_column($post->items, 'id'));
        $this->get('/belajar')->assertOk();
    }

    public function test_jawaban_divalidasi_dan_percobaan_tidak_diacak_ulang(): void
    {
        $student = $this->siswa();
        $this->open('A2');
        $this->actingAs($student)->post('/tes/pre');
        $attempt = TestAttempt::sole();
        $this->post('/tes/pre/soal/1', ['jawaban' => $attempt->items[1]['options'][0]])->assertSessionHasErrors('jawaban');
        $this->post('/tes/pre/soal/1')->assertSessionHasErrors('jawaban');
        $this->get('/tes/pre/soal/21')->assertNotFound();
        $this->post('/tes/pre/soal/1', ['jawaban' => 'dont_know'])->assertRedirect('/tes/pre/soal/2');
        $this->post('/tes/pre/selesai')->assertSessionHas('error');
        $this->assertNull($attempt->refresh()->completed_at);
        // Lanjut dari perangkat lain: soal dan urutannya sama, mulai dari nomor yang belum dijawab.
        $this->post('/tes/pre')->assertRedirect('/tes/pre/soal/2');
        $this->assertSame($attempt->items, TestAttempt::sole()->items);
        // Guru menutup kelas: tes yang sudah dimulai tetap bisa diselesaikan.
        $this->open(null);
        $this->actingAs($student)->get('/tes/pre')->assertSee('Lanjutkan tes');
    }

    public function test_akun_lama_memilih_kelas_dulu(): void
    {
        $student = $this->siswa(['prodi' => null, 'kelas' => null]);
        $this->actingAs($student)->get('/tes/pre')->assertSee('Pilih prodi dan kelasmu dulu');
        $this->post('/tes/kelas', ['prodi' => 'TJKT', 'kelas' => 'XII']);
        $this->assertSame('TJKT', $student->refresh()->prodi);
        $this->post('/tes/kelas', ['prodi' => 'AKL', 'kelas' => 'X'])->assertForbidden();
    }

    public function test_halaman_dan_unduhan_guru(): void
    {
        $student = $this->siswa(['name' => '=HYPERLINK("x")']);
        $this->open('A2');
        $this->actingAs($student);
        $this->work('pre');
        $this->get('/guru/tes')->assertForbidden();
        $this->get('/guru/tes/unduh')->assertForbidden();
        $this->actingAs($this->teacher())->get('/guru/tes')->assertOk()->assertSee('1 siswa. Selesai pre-test 1, post-test 0.');
        $lines = explode("\n", trim($this->get('/guru/tes/unduh')->assertOk()->streamedContent()));
        $this->assertCount(21, $lines);
        $this->assertStringStartsWith("'=", str_getcsv($lines[1], escape: '')[1]);
        $this->put('/guru/tes/RPL/X', ['band' => 'A2'])->assertNotFound();
        $this->put('/guru/tes/AKL/X', ['band' => 'C2'])->assertSessionHasErrors('band');
        $this->assertSame('A2', ClassTest::sole()->band);
    }
}
