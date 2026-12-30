<x-app title="Belajar">
    <h1>Halo, {{ auth()->user()->name }}</h1>
    <section class="sheet">
        <h2>Target Kata Hari Ini</h2>
        @if ($targets->isEmpty())
            <p class="muted">Belum ada target kata dari guru.</p>
        @else
            <p>{{ $targets->take(6)->pluck('word')->implode(', ') }}{{ $targets->count() > 6 ? ', dan '.($targets->count() - 6).' kata lain' : '' }}</p>
            <a class="button primary" href="{{ route('siswa.target') }}">Lihat {{ $targets->count() }} kata</a>
        @endif
    </section>
    <section class="sheet">
        <h2>Level</h2>
        <p class="muted">Pilih level untuk mencari kata yang mau dipelajari.</p>
        <ul class="levels">
            @foreach (App\Models\VocabWord::LEVELS as $level)
                <li><a href="{{ route('siswa.jelajah', $level) }}" class="{{ isset($counts[$level]) ? '' : 'empty' }}">
                    <strong>{{ $level }}</strong><small>{{ isset($counts[$level]) ? number_format($counts[$level], 0, ',', '.').' kata' : 'Belum ada kata' }}</small></a></li>
            @endforeach
        </ul>
    </section>
</x-app>
