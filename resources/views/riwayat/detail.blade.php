<x-app :title="$session->story_title">
    <p><a href="{{ route('riwayat', ['tab' => 'sesi']) }}">Kembali ke riwayat</a></p>
    <article class="sheet">
        <h1 class="story-title">{{ $session->story_title }}</h1>
        <p class="muted">{{ $session->created_at->format('j/n/Y H:i') }}</p>
        <x-story :session="$session" />
        @if ($session->story_translation)<details class="translation"><summary>Terjemahan</summary><p>{{ $session->story_translation }}</p></details>@endif
    </article>
</x-app>
