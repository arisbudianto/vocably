<x-app title="Tes" wide>
    <div class="heading"><h1>Pre-Test dan Post-Test</h1><a class="button" href="{{ route('guru.tes.unduh') }}">Unduh jawaban (CSV)</a></div>
    <section class="sheet">
        <p>Siswa baru bisa belajar setelah menyelesaikan pre-test. Pre-test terbuka begitu level soal kelasnya dipilih.</p>
        <p>Centang post-test setelah kegiatan belajar kelas itu selesai. Siswa langsung diarahkan ke post-test, dengan 20 kata yang sama seperti pre-test.</p>
        <p class="muted">Ganti level soal hanya sebelum ada siswa yang mulai. Siswa yang sudah mulai tetap memakai level lamanya.</p>
    </section>
    @foreach (App\Models\User::PRODI as $prodi => $name)
        <section class="sheet">
            <h2>{{ $name }}</h2>
            @foreach (App\Models\User::KELAS as $kelas)
                @php
                    $key = $prodi.'|'.$kelas;
                    $setting = $settings->get($key);
                    $total = $students->get($key)?->total ?? 0;
                    $id = Str::lower($prodi.'-'.$kelas);
                @endphp
                <form class="class-test" method="post" action="{{ route('guru.tes.atur', [$prodi, $kelas]) }}">
                    @csrf @method('put')
                    <div><strong>Kelas {{ $kelas }}</strong><small>{{ $total }} siswa. Selesai pre-test {{ (int) $done->get($key)?->pre }}, post-test {{ (int) $done->get($key)?->post }}.</small></div>
                    <label for="band-{{ $id }}">Level soal
                        <select id="band-{{ $id }}" name="band">
                            <option value="">Belum dibuka</option>
                            @foreach (App\Support\TestInstrument::BANDS as $band)<option value="{{ $band }}" @selected($setting?->band === $band)>{{ $band }}</option>@endforeach
                        </select></label>
                    <label class="check"><input type="checkbox" name="post_open" value="1" @checked($setting?->post_open)> Buka post-test</label>
                    <button>Simpan<span class="sr-only"> kelas {{ $kelas }} {{ $prodi }}</span></button>
                </form>
            @endforeach
        </section>
    @endforeach
</x-app>
