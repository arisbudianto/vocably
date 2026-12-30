<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    private function siswa(): User
    {
        return User::factory()->create(['name' => 'Siti', 'email' => 'siti@example.test', 'password' => 'rahasia-123', 'prodi' => 'AKL', 'kelas' => 'X']);
    }

    private array $form = ['name' => 'Siti Aminah', 'email' => 'siti@example.test', 'prodi' => 'PM', 'kelas' => 'XI'];

    public function test_siswa_mengubah_profil_sebelum_pretest(): void
    {
        $this->actingAs($user = $this->siswa())->get('/profil')->assertOk()->assertSee('value="AKL" selected', false);
        $this->put('/profil', $this->form + ['role' => 'guru'])->assertSessionHasNoErrors()->assertRedirect('/profil');
        $user->refresh();
        $this->assertSame(['Siti Aminah', 'PM', 'XI', 'siswa'], [$user->name, $user->prodi, $user->kelas, $user->role]);
        $this->put('/profil', ['prodi' => 'RPL', 'kelas' => ''] + $this->form)->assertSessionHasErrors(['prodi', 'kelas']);
    }

    public function test_kelas_terkunci_setelah_pretest_dimulai(): void
    {
        $this->actingAs($user = $this->finishTest($this->siswa()))->get('/profil')->assertSee('Tidak bisa diganti');
        $this->put('/profil', $this->form)->assertSessionHasNoErrors();
        $user->refresh();
        $this->assertSame(['Siti Aminah', 'AKL', 'X'], [$user->name, $user->prodi, $user->kelas]);
    }

    public function test_ganti_email_butuh_password_dan_email_unik(): void
    {
        User::factory()->create(['email' => 'lain@example.test']);
        $this->actingAs($user = $this->siswa());
        $new = ['email' => 'Baru@Example.test'] + $this->form;
        $this->put('/profil', $new)->assertSessionHasErrors('password_lama');
        $this->put('/profil', $new + ['password_lama' => 'salah'])->assertSessionHasErrors('password_lama');
        $this->put('/profil', ['email' => 'lain@example.test', 'password_lama' => 'rahasia-123'] + $this->form)->assertSessionHasErrors('email');
        $this->assertSame('siti@example.test', $user->refresh()->email);
        $this->put('/profil', $new + ['password_lama' => 'rahasia-123'])->assertSessionHasNoErrors();
        $this->assertSame('baru@example.test', $user->refresh()->email);
    }

    public function test_hanya_untuk_siswa(): void
    {
        $this->get('/profil')->assertRedirect('/masuk');
        $this->actingAs($this->teacher())->get('/profil')->assertForbidden();
    }
}
