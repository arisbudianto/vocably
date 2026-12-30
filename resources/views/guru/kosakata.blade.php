<x-app title="Kosakata">
    <div class="heading"><h1>Kosakata</h1><a class="button primary" href="{{ route('guru.kosakata.baru') }}">Tambah Kosakata</a></div>
    <form class="search" method="get">
        <label class="sr-only" for="level">Level</label><select id="level" name="level">@foreach (App\Models\VocabWord::LEVELS as $item)<option @selected($item === $level)>{{ $item }}</option>@endforeach</select>
        <label class="sr-only" for="cari">Cari kata</label><input id="cari" type="search" name="cari" value="{{ $search }}" placeholder="Cari kata"><button>Cari</button>
    </form>
    @if ($words->isEmpty())
        <p class="sheet muted">{{ $search === '' ? "Belum ada kosakata di level $level." : "Tidak ada kosakata yang cocok dengan \"$search\"." }}</p>
    @else
        <ul class="words sheet">
            @foreach ($words as $word)
                <li><a href="{{ route('guru.kosakata.edit', $word) }}"><strong lang="en">{{ $word->word }}</strong><small>{{ $word->shortTranslation() ?? 'Belum ada terjemahan' }} · {{ $word->topics->pluck('name')->implode(', ') ?: 'Tanpa topik' }}</small></a></li>
            @endforeach
        </ul>
        {{ $words->links('pagination') }}
    @endif
</x-app>
