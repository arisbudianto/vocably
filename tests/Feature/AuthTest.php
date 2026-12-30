<?php

namespace Tests\Feature;

use App\Models\TeacherAccessCode;
use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    private array $form = ['name' => 'Siti', 'email' => 'Siti@Example.test', 'password' => 'rahasia-123', 'prodi' => 'AKL', 'kelas' => 'XI'];

    public function test_pendaftar_menjadi_siswa_walau_mengirim_role(): void
    {
        $this->post('/daftar', $this->form + ['role' => 'guru'])->assertRedirect('/');
        $this->assertSame('siswa', User::sole()->role);
        $this->assertSame('siti@example.test', User::sole()->email);
        $this->assertAuthenticated();
    }

    public function test_guru_butuh_kode_aktif_dan_peka_huruf_besar(): void
    {
        TeacherAccessCode::create(['code' => 'k7Rq2mXf', 'active' => true]);
        TeacherAccessCode::create(['code' => 'mati1234', 'active' => false]);
        foreach (['salah123', 'K7RQ2MXF', 'mati1234', ''] as $code) {
            $this->post('/daftar', $this->form + ['sebagai_guru' => '1', 'kode_guru' => $code])->assertSessionHasErrors('kode_guru');
        }
        $this->assertSame(0, User::count());

        $this->post('/daftar', $this->form + ['sebagai_guru' => '1', 'kode_guru' => 'k7Rq2mXf'])->assertRedirect('/');
        $this->assertTrue(User::sole()->isTeacher());
        $this->assertNotNull(User::sole()->teacher_access_code_id);
        // Prodi dan kelas hanya untuk siswa.
        $this->assertNull(User::sole()->prodi);
    }

    public function test_siswa_wajib_memilih_prodi_dan_kelas(): void
    {
        $this->get('/daftar')->assertOk()->assertSee('TJKT: Teknik Jaringan Komputer dan Telekomunikasi');
        foreach (['', 'RPL'] as $prodi) {
            $this->post('/daftar', ['prodi' => $prodi, 'kelas' => 'XIII'] + $this->form)->assertSessionHasErrors(['prodi', 'kelas']);
        }
        $this->assertSame(0, User::count());
        $this->post('/daftar', $this->form)->assertRedirect('/');
        $this->assertSame(['AKL', 'XI'], [User::sole()->prodi, User::sole()->kelas]);
        $this->get('/tes/pre')->assertSee('Kelas XI AKL');
    }

    public function test_tebakan_kode_guru_dibatasi(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/daftar', $this->form + ['sebagai_guru' => '1', 'kode_guru' => "tebak$i"]);
        }
        TeacherAccessCode::create(['code' => 'k7Rq2mXf', 'active' => true]);
        $this->post('/daftar', $this->form + ['sebagai_guru' => '1', 'kode_guru' => 'k7Rq2mXf'])->assertSessionHas('error');
        $this->assertSame(0, User::count());
    }

    public function test_masuk_dan_ganti_password(): void
    {
        $user = $this->finishTest(User::factory()->create(['email' => 'siti@example.test', 'password' => 'rahasia-123']));
        $this->post('/masuk', ['email' => 'siti@example.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/masuk', ['email' => 'SITI@example.test', 'password' => 'rahasia-123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $new = ['password' => 'baru-456789', 'password_confirmation' => 'baru-456789'];
        $this->post('/password', ['password_lama' => 'salah'] + $new)->assertSessionHasErrors('password_lama');
        $this->post('/password', ['password_lama' => 'rahasia-123'] + $new)->assertRedirect('/');
        $this->get('/belajar')->assertOk();
        $this->post('/keluar');
        $this->post('/masuk', ['email' => 'siti@example.test', 'password' => 'baru-456789']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_halaman_dipisah_per_role(): void
    {
        $this->get('/belajar')->assertRedirect('/masuk');
        $this->actingAs($this->student())->get('/guru/kosakata')->assertForbidden();
        $this->actingAs($this->teacher())->get('/belajar')->assertForbidden();
    }

    public function test_http_dialihkan_ke_https_di_produksi(): void
    {
        config(['session.secure' => true]);
        $this->get('http://localhost/masuk?a=1')->assertStatus(301)->assertRedirect('https://localhost/masuk?a=1');
        $this->get('https://localhost/masuk')->assertOk();
    }
}
