<x-app title="Sesi selesai">
    <h1>Sesi selesai</h1>
    <p class="muted">Kata menjadi Mastered kalau benar di Cloze Test dan kamu pakai sendiri di Co-Write tanpa saran.</p>
    <ul class="words sheet">
        @foreach ($session->words as $word)
            <li><a data-kamus href="{{ route('kata.show', $word) }}"><strong lang="en">{{ $word->word }}</strong></a><x-mastery :status="$progress[$word->id] ?? null" /></li>
        @endforeach
    </ul>
    <div class="actions"><a class="button" href="{{ route('riwayat') }}">Lihat riwayat</a><a class="button primary" href="{{ route('siswa.dashboard') }}">Belajar lagi</a></div>
</x-app>
