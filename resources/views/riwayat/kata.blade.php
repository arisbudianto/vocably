<x-app title="Riwayat">
    @include('riwayat.tabs', ['tab' => 'kata'])
    <nav class="chips" aria-label="Saring status">
        @foreach (['' => 'Semua', 'mastered' => 'Mastered', 'difficult' => 'Difficult'] as $key => $label)
            <a href="{{ route('riwayat', $key ? ['status' => $key] : []) }}" @if ((string) $filter === $key) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    @if ($progress->isEmpty())
        <p class="sheet muted">{{ match ($filter) { 'difficult' => 'Tidak ada kata yang perlu diulang.', 'mastered' => 'Belum ada kata yang Mastered.', default => 'Belum ada kata yang dipelajari.' } }}</p>
    @elseif ($filter === 'difficult')
        <form method="post" action="{{ route('belajar.mulai') }}" data-pilih>
            @csrf<input type="hidden" name="sumber" value="pelajariUlangDifficult">
            <div class="select-bar"><span><span data-terpilih>0</span> kata dipilih</span>
                <button type="button" class="link" data-semua>Pilih semua</button><button type="button" class="link" data-kosongkan>Batalkan pilihan</button></div>
            <ul class="words sheet">
                @foreach ($progress as $item)
                    <li><label class="check"><input type="checkbox" name="kata[]" value="{{ $item->vocab_word_id }}"><span><strong lang="en">{{ $item->word->word }}</strong><small>{{ $item->word->shortTranslation() }}</small></span></label>
                        <a data-kamus href="{{ route('kata.show', $item->word) }}">Arti<span class="sr-only"> {{ $item->word->word }}</span></a></li>
                @endforeach
            </ul>
            <div class="bottom-bar"><button class="primary block" data-mulai>Pelajari Kembali</button></div>
        </form>
    @else
        <ul class="words sheet">
            @foreach ($progress as $item)
                <li><a data-kamus href="{{ route('kata.show', $item->word) }}"><strong lang="en">{{ $item->word->word }}</strong><small>{{ $item->word->shortTranslation() }}</small></a><x-mastery :status="$item->mastery_status" /></li>
            @endforeach
        </ul>
    @endif
</x-app>
