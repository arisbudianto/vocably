<x-app title="Baca Cerita" :phase="1">
    <h1>Baca Cerita</h1>
    <p class="muted">Kata target: {{ implode(', ', $session->targetWords()) }}</p>
    <form class="sheet" method="post" action="{{ route('belajar.cerita', $session) }}" data-tunggu="Membuat cerita...">
        @csrf
        <x-field name="judul" label="Judul atau konteks cerita" :value="$session->story_title" maxlength="200" placeholder="Contoh: liburan ke pantai" required />
        <button class="{{ $session->story_content ? '' : 'primary' }}">{{ $session->story_content ? 'Buat Ulang Cerita' : 'Buat Cerita' }}</button>
    </form>
    @if ($session->story_content)
        <article class="sheet">
            <h2 class="story-title">{{ $session->story_title }}</h2>
            <x-story :session="$session" />
            <details class="translation"><summary>Terjemahan</summary><p>{{ $session->story_translation }}</p></details>
        </article>
        <form class="bottom-bar" method="post" action="{{ route('belajar.kunci', $session) }}" data-tunggu="Sebentar...">
            @csrf<button class="primary block">Lanjut ke Cloze Test</button>
        </form>
    @endif
</x-app>
