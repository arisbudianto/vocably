<x-app title="Target Kata">
    <div class="heading"><h1>Target Kata</h1><a class="button primary" href="{{ route('guru.target.baru') }}">Set Target Baru</a></div>
    @forelse ($sets as $set)
        <section class="sheet">
            <div class="heading"><h2>Level {{ $set->cefr_level }} · {{ $set->words->count() }} kata</h2><span class="badge {{ Str::lower($set->status()) }}">{{ $set->status() }}</span></div>
            <p lang="en">{{ $set->words->pluck('word')->implode(', ') }}</p>
            <div class="heading"><small class="muted">{{ $set->start_at->format('j/n/Y') }} sampai {{ $set->end_at?->format('j/n/Y') ?? 'tanpa batas akhir' }}</small>
                @if ($set->status() !== 'Selesai')<form method="post" action="{{ route('guru.target.hentikan', $set) }}">@csrf<button class="link danger">Hentikan</button></form>@endif</div>
        </section>
    @empty
        <p class="sheet muted">Belum ada target kata. Pilih "Set Target Baru" untuk menentukan kata yang dipelajari siswa.</p>
    @endforelse
</x-app>
