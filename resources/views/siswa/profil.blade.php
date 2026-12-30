<x-app title="Edit profil">
    <form class="sheet narrow" method="post" data-tunggu="Menyimpan...">
        @csrf @method('put')
        <h1>Edit profil</h1>
        <x-field name="name" label="Nama" :value="$user->name" autocomplete="name" maxlength="100" required />
        <x-field name="email" label="Email" type="email" :value="$user->email" autocomplete="username" required />
        <x-field name="password_lama" label="Password saat ini" type="password" autocomplete="current-password" hint="Hanya perlu diisi kalau kamu mengganti email." />
        @if ($classLocked)
            <div class="field"><strong>Prodi dan kelas</strong><p>{{ $user->kelas }} {{ $user->prodi }}</p>
                <small>Tidak bisa diganti karena pre-test sudah dimulai.</small></div>
        @else
            <x-select name="prodi" label="Prodi" :options="App\Models\User::PRODI" :value="$user->prodi" required />
            <x-select name="kelas" label="Kelas" :options="array_combine(App\Models\User::KELAS, App\Models\User::KELAS)" :value="$user->kelas" required />
        @endif
        <button class="primary block">Simpan</button>
        <p class="center"><a href="{{ route('beranda') }}">Kembali</a></p>
    </form>
</x-app>
