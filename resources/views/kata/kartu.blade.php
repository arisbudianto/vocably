<article class="entry" data-kamus-kata="{{ $word->word }}">
    <header>
        <h2 lang="en">{{ $word->word }}</h2>
        <button type="button" class="speak" data-ucapkan>Dengarkan</button>
    </header>
    <p class="muted"><span data-fonetik></span> {{ $word->cefr_level }}@if ($word->topics->isNotEmpty()) · {{ $word->topics->pluck('name')->implode(', ') }}@endif</p>
    @foreach ($word->meanings as $meaning)
        <section data-pos="{{ $meaning->pos }}">
            <p><span class="badge pos">{{ $meaning->pos }}</span>
                @if ($meaning->translation !== null)<strong>{{ $meaning->translation }}</strong>
                @elseif (! auth()->user()->isTeacher())<strong data-terjemahkan="{{ route('kata.terjemahan', [$word, $meaning]) }}">Memuat terjemahan...</strong>
                @else<strong>Belum ada terjemahan</strong>@endif</p>
            <div data-definisi lang="en"></div>
        </section>
    @endforeach
    <p class="muted" data-status-kamus>Memuat definisi bahasa Inggris...</p>
    @unless (auth()->user()->isTeacher())
        <form method="post" action="{{ route('keranjang.toggle', $word) }}" data-keranjang>@csrf
            <button class="add labelled" aria-pressed="{{ $inCart ? 'true' : 'false' }}">kata pilihan</button></form>
    @endunless
</article>
