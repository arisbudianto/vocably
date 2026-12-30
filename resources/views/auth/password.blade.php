<x-app title="Ganti password">
    <form class="sheet narrow" method="post">
        @csrf
        <h1>Ganti password</h1>
        <x-field name="password_lama" label="Password saat ini" type="password" autocomplete="current-password" required />
        <x-field name="password" label="Password baru" type="password" autocomplete="new-password" minlength="8" hint="Minimal 8 karakter." required />
        <x-field name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" minlength="8" required />
        <button class="primary block">Simpan password</button>
    </form>
</x-app>
