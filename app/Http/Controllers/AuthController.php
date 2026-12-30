<?php

namespace App\Http\Controllers;

use App\Models\TeacherAccessCode;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $credentials['email'] = Str::lower($credentials['email']);

        if (! Auth::attempt($credentials, $request->boolean('ingat'))) {
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('beranda'));
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', Password::min(8), 'max:72'],
            'sebagai_guru' => ['boolean'],
            'prodi' => ['exclude_if:sebagai_guru,1', 'required', Rule::in(array_keys(User::PRODI))],
            'kelas' => ['exclude_if:sebagai_guru,1', 'required', Rule::in(User::KELAS)],
            'kode_guru' => ['required_if_accepted:sebagai_guru', 'nullable', 'string', 'max:32'],
        ]);

        $user = new User(Arr::only($data, ['name', 'email', 'password', 'prodi', 'kelas']));
        if ($request->boolean('sebagai_guru')) {
            // Kode salah berarti pendaftaran ditolak, bukan diam-diam menjadi siswa.
            $code = TeacherAccessCode::where('code', trim($data['kode_guru']))->where('active', true)->first()
                ?? throw ValidationException::withMessages(['kode_guru' => 'Kode akses tidak valid.']);
            $user->role = User::GURU;
            $user->teacher_access_code_id = $code->id;
        }
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('beranda');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password_lama' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::min(8), 'max:72', 'confirmed'],
        ]);
        $request->user()->update(['password' => $data['password']]);
        // Sesi di perangkat lain ikut keluar.
        Auth::logoutOtherDevices($data['password']);

        return redirect()->route('beranda')->with('status', 'Password berhasil diganti.');
    }
}
