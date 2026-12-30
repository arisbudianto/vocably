<?php

namespace Tests\Feature;

use App\Models\TargetWordSet;
use App\Models\Topic;
use App\Models\VocabWord;
use Tests\TestCase;

class VocabularyTest extends TestCase
{
    public function test_jelajah_tiga_mode_dan_pencarian(): void
    {
        $travel = Topic::create(['name' => 'Travel']);
        $this->word('ticket', 'tiket', pos: 'noun')->topics()->attach($travel);
        $this->word('about', 'tentang', pos: 'preposition');
        $this->actingAs($this->student());
        $this->get('/level/A1')->assertSee('about')->assertDontSee('tiket');
        $this->get('/level/A1?mode=tema&kelompok=Travel')->assertSee('tiket')->assertDontSee('tentang');
        $this->get('/level/A1?mode=pos&kelompok=preposition')->assertSee('tentang')->assertDontSee('tiket');
        $this->get('/level/A1?cari=TICK')->assertSee('tiket')->assertDontSee('tentang');
        $this->get('/level/A1?cari=%25')->assertDontSee('tiket');
        $this->get('/level/C2')->assertSee('Belum ada kata di level C2');
        $this->get('/level/Z9')->assertNotFound();
    }

    public function test_guru_menambah_kata_dengan_terjemahan_ai(): void
    {
        $topic = Topic::create(['name' => 'Travel']);
        $this->actingAs($this->teacher());
        $form = ['word' => ' Souvenir ', 'level' => 'B1', 'topik' => [$topic->id], 'topik_baru' => 'Oleh-oleh',
            'makna' => [['pos' => 'noun', 'translation' => ''], ['pos' => 'verb', 'translation' => 'mengenang']]];
        $this->fakeAi(['translation' => 'oleh-oleh']);
        $this->post('/guru/kosakata', $form)->assertSessionHasNoErrors();
        $word = VocabWord::where('word', 'souvenir')->sole();
        $this->assertSame(['oleh-oleh', 'mengenang'], $word->meanings->pluck('translation')->all());
        $this->assertSame(['Oleh-oleh', 'Travel'], $word->topics->pluck('name')->all());

        $this->post('/guru/kosakata', $form)->assertRedirect("/guru/kosakata/$word->id")->assertSessionHas('error');
        $this->fakeAi(500);
        $this->post("/guru/kosakata/$word->id/makna", ['pos' => 'adjective'])->assertSessionHas('status');
        $this->assertNull($word->meanings()->get()->last()->translation);
        $this->put("/guru/kosakata/$word->id/topik", ['topik' => [$topic->id]]);
        $this->assertSame(['Travel'], $word->topics()->pluck('name')->all());
        $this->post('/guru/kosakata', ['word' => 'a]]b'] + $form)->assertSessionHasErrors('word');
        foreach (['/guru/kosakata', '/guru/kosakata/baru', "/guru/kosakata/$word->id", "/kata/$word->id"] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_terjemahan_kosong_tampil_tanpa_disimpan(): void
    {
        $meaning = $this->word('odd', 'x')->meanings->first();
        $meaning->update(['translation' => null]);
        $this->actingAs($this->student());
        $this->fakeAi(['translation' => 'aneh']);
        $this->postJson("/kata/$meaning->vocab_word_id/makna/$meaning->id/terjemahan")->assertJson(['translation' => 'aneh']);
        $this->assertNull($meaning->refresh()->translation);
    }

    public function test_target_guru_muncul_sesuai_tanggal(): void
    {
        $teacher = $this->teacher();
        [$now, $later] = [$this->word('ticket'), $this->word('museum')];
        $this->actingAs($teacher);
        $this->get('/guru/target/baru')->assertOk();
        $this->getJson('/guru/target/cari?level=A1&cari=tick')->assertJsonCount(1);
        $today = now()->format('Y-m-d');
        $this->post('/guru/target', ['level' => 'A1', 'kata' => [$now->id], 'mulai' => $today, 'selesai' => $today])->assertSessionHasNoErrors();
        $this->post('/guru/target', ['level' => 'A1', 'kata' => [$later->id], 'mulai' => now()->addDay()->format('Y-m-d'), 'tanpa_akhir' => 1])->assertSessionHasNoErrors();
        $this->post('/guru/target', ['level' => 'A1', 'kata' => [$now->id], 'mulai' => $today, 'selesai' => '2020-01-01'])->assertSessionHasErrors('selesai');
        $this->get('/guru/target')->assertSee('Aktif')->assertSee('Mendatang');

        $student = $this->student();
        $this->actingAs($student)->get('/target')->assertSee('ticket')->assertDontSee('museum');
        $set = TargetWordSet::first();
        $this->actingAs($this->teacher())->post("/guru/target/$set->id/hentikan")->assertNotFound();
        $this->actingAs($teacher)->post("/guru/target/$set->id/hentikan");
        $this->actingAs($student)->get('/belajar')->assertSee('Belum ada target kata');
    }
}
