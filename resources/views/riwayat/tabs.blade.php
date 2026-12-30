<h1>Riwayat</h1>
<nav class="tabs" aria-label="Riwayat">
    <a href="{{ route('riwayat') }}" @if ($tab === 'kata') aria-current="page" @endif>Per Kata</a>
    <a href="{{ route('riwayat', ['tab' => 'sesi']) }}" @if ($tab === 'sesi') aria-current="page" @endif>Per Sesi</a>
</nav>
