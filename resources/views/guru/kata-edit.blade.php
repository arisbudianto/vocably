<x-app :title="$word->word">
    <p><a href="{{ route('guru.kosakata', ['level' => $word->cefr_level]) }}">Kembali ke kosakata {{ $word->cefr_level }}</a></p>
    <h1 lang="en">{{ $word->word }}</h1>
    <section class="sheet">
        <h2>Makna</h2>
        <ul class="words">@foreach ($word->meanings as $meaning)<li><span><span class="badge pos">{{ $meaning->pos }}</span> {{ $meaning->translation ?? 'Belum ada terjemahan' }}</span></li>@endforeach</ul>
        <form method="post" action="{{ route('guru.kosakata.makna', $word) }}" data-tunggu="Menyimpan...">
            @csrf
            <div class="row">
                <div class="field"><label for="pos">Jenis kata</label><select id="pos" name="pos">@foreach (App\Models\WordMeaning::POS as $pos)<option>{{ $pos }}</option>@endforeach</select></div>
                <div class="field grow"><label for="translation">Terjemahan (kosongkan untuk dibuatkan AI)</label><input id="translation" name="translation" maxlength="255"></div>
            </div>
            <button>Tambah makna</button>
        </form>
    </section>
    <form class="sheet" method="post" action="{{ route('guru.kosakata.topik', $word) }}">
        @csrf @method('put')
        @include('guru._topik', ['chosen' => old('topik', $word->topics->pluck('id')->all())])
        <button class="primary">Simpan Topik</button>
    </form>
</x-app>
