<x-app :title="'Level '.$level" wide>
    <h1>Kosakata {{ $level }}</h1>
    @if ($groups->isEmpty())
        <p class="sheet muted">Belum ada kata di level {{ $level }}. Kata baru akan muncul setelah guru menambahkannya.</p>
    @else
        <form class="search" method="get">
            <input type="hidden" name="mode" value="{{ $mode }}"><input type="hidden" name="kelompok" value="{{ $group }}">
            <label class="sr-only" for="cari">Cari kata</label>
            <input id="cari" type="search" name="cari" value="{{ $search }}" placeholder="Cari kata di level {{ $level }}">
            <button>Cari</button>
        </form>
        <nav class="tabs" aria-label="Cara mengelompokkan kata">
            @foreach (['abjad' => 'Abjad', 'tema' => 'Tema', 'pos' => 'Jenis kata'] as $key => $label)
                <a href="{{ route('siswa.jelajah', [$level, 'mode' => $key]) }}" @if ($mode === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        @if ($search === '')
            <nav class="chips" aria-label="Kelompok">
                @foreach ($groups as $label => $total)
                    <a href="{{ route('siswa.jelajah', [$level, 'mode' => $mode, 'kelompok' => $label]) }}" @if ((string) $label === $group) aria-current="true" @endif>{{ $label }} <small>{{ $total }}</small></a>
                @endforeach
            </nav>
        @endif
        @if ($results->isEmpty())
            <p class="sheet muted">Tidak ada kata yang cocok dengan "{{ $search }}".</p>
        @else
            <ul class="words grid">
                @foreach ($results as $word)
                    @php $selected = $cart->contains($word->id); @endphp
                    <li><a data-kamus href="{{ route('kata.show', $word) }}"><strong lang="en">{{ $word->word }}</strong><small>{{ $word->shortTranslation() ?? 'Belum ada terjemahan' }}</small></a>
                        <x-mastery :status="$statuses[$word->id] ?? null" />
                        <form method="post" action="{{ route('keranjang.toggle', $word) }}" data-keranjang>@csrf
                            <button class="add" aria-pressed="{{ $selected ? 'true' : 'false' }}" aria-label="Pilih {{ $word->word }}"></button></form></li>
                @endforeach
            </ul>
            {{ $results->links('pagination') }}
        @endif
    @endif
    <div class="bottom-bar" id="bar-keranjang" @if ($cart->isEmpty()) hidden @endif>
        <a class="button primary block" href="{{ route('keranjang') }}">Lihat <span data-jumlah>{{ $cart->count() }}</span> kata pilihan</a>
    </div>
</x-app>
