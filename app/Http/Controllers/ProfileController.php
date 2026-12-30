<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('siswa.profil', ['user' => $request->user(), 'classLocked' => $this->classLocked($request->user())]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $locked = $this->classLocked($user);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            // Email dipakai untuk masuk, jadi HP yang tertinggal terbuka tidak boleh cukup untuk menggantinya.
            'password_lama' => $request->input('email') === $user->email ? ['exclude'] : ['required', 'current_password'],
            'prodi' => $locked ? ['exclude'] : ['required', Rule::in(array_keys(User::PRODI))],
            'kelas' => $locked ? ['exclude'] : ['required', Rule::in(User::KELAS)],
        ], ['password_lama.required' => 'Isi password saat ini untuk mengganti email.']);
        $user->update(Arr::except($data, 'password_lama'));

        return redirect()->route('profil')->with('status', 'Profil berhasil disimpan.');
    }

    /**
     * Level soal dan pembukaan post-test diatur per kelas. Pindah kelas sesudah pre-test dimulai
     * akan mengacaukan data tes, jadi prodi dan kelas dikunci sejak saat itu.
     */
    private function classLocked(User $user): bool
    {
        return $user->prodi !== null && $user->kelas !== null && $user->testAttempts()->exists();
    }
}
