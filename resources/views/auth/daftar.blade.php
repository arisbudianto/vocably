<x-app title="Daftar">
    <form class="sheet narrow" method="post">
        @csrf
        <h1>Daftar</h1>
        <x-field name="name" label="Nama" autocomplete="name" maxlength="100" required autofocus />
        <x-field name="email" label="Email" type="email" autocomplete="username" required />
        <x-field name="password" label="Password" type="password" autocomplete="new-password" minlength="8" hint="Minimal 8 karakter." required />
        <fieldset id="data-siswa" @if (old('sebagai_guru')) hidden disabled @endif>
            <x-select name="prodi" label="Prodi" :options="App\Models\User::PRODI" required />
            <x-select name="kelas" label="Kelas" :options="array_combine(App\Models\User::KELAS, App\Models\User::KELAS)" required />
        </fieldset>
        <label class="check"><input type="checkbox" name="sebagai_guru" value="1" data-toggle="kode-guru" @checked(old('sebagai_guru'))> Daftar sebagai guru</label>
        <div id="kode-guru" @if (! old('sebagai_guru')) hidden @endif>
            <x-field name="kode_guru" label="Kode akses guru" autocomplete="off" maxlength="32" />
        </div>
        <button class="primary block">Daftar</button>
        <p class="center"><a href="{{ route('login') }}">Sudah punya akun? Masuk</a></p>
    </form>
</x-app>
