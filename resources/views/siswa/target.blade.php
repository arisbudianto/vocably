<x-app title="Target Kata Hari Ini">
    <h1>Target Kata Hari Ini</h1>
    @if ($words->isEmpty())
        <p class="sheet muted">Belum ada target kata dari guru.</p>
    @else
        <ul class="words sheet">
            @foreach ($words as $word)
                <li><a data-kamus href="{{ route('kata.show', $word) }}"><strong lang="en">{{ $word->word }}</strong><small>{{ $word->shortTranslation() }}</small></a>
                    <x-mastery :status="$statuses[$word->id] ?? null" /></li>
            @endforeach
        </ul>
        <form class="bottom-bar" method="post" action="{{ route('belajar.mulai') }}">
            @csrf<input type="hidden" name="sumber" value="targetGuru">
            <button class="primary block">Belajar Kata Ini dengan Cerita</button>
        </form>
    @endif
</x-app>
