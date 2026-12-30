<x-app title="Kata pilihan">
    <h1>Kata pilihan</h1>
    @if ($words->isEmpty())
        <div class="sheet"><p class="muted">Belum ada kata yang dipilih.</p><a class="button primary" href="{{ route('siswa.dashboard') }}">Pilih level</a></div>
    @else
        <ul class="words sheet">
            @foreach ($words as $word)
                <li><a data-kamus href="{{ route('kata.show', $word) }}"><strong lang="en">{{ $word->word }}</strong><small>{{ $word->shortTranslation() }}</small></a>
                    <form method="post" action="{{ route('keranjang.toggle', $word) }}">@csrf<button class="link danger" aria-label="Hapus {{ $word->word }}">Hapus</button></form></li>
            @endforeach
        </ul>
        <form class="bottom-bar" method="post" action="{{ route('belajar.mulai') }}">
            @csrf<input type="hidden" name="sumber" value="keranjangPelajari">
            <button class="primary block">Belajar {{ $words->count() }} Kata dengan Cerita</button>
        </form>
    @endif
</x-app>
