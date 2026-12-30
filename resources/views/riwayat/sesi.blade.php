<x-app title="Riwayat sesi">
    @include('riwayat.tabs', ['tab' => 'sesi'])
    @forelse ($sessions as $session)
        <a class="sheet session" href="{{ route('riwayat.sesi', $session) }}">
            <strong>{{ $session->story_title }}</strong>
            <small>{{ $session->created_at->format('j/n/Y H:i') }} · {{ $session->words->count() }} kata</small>
            <span lang="en">{{ $session->words->pluck('word')->implode(', ') }}</span>
        </a>
    @empty
        <p class="sheet muted">Belum ada sesi belajar.</p>
    @endforelse
    {{ $sessions->links('pagination') }}
</x-app>
