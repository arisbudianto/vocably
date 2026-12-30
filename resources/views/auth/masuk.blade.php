<x-app title="Masuk">
    <form class="sheet narrow" method="post">
        @csrf
        <h1>Masuk</h1>
        <x-field name="email" label="Email" type="email" autocomplete="username" required autofocus />
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
        <label class="check"><input type="checkbox" name="ingat" value="1"> Tetap masuk di perangkat ini</label>
        <button class="primary block">Masuk</button>
        <p class="center"><a href="{{ route('daftar') }}">Belum punya akun? Daftar</a></p>
    </form>
</x-app>
