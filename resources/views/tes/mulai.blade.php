<x-app :title="App\Models\TestAttempt::TITLES[$stage]">
    <h1>{{ App\Models\TestAttempt::TITLES[$stage] }}</h1>
    @if ($needsClass)
        <form class="sheet" method="post" action="{{ route('tes.kelas') }}">
            @csrf
            <p>Pilih prodi dan kelasmu dulu.</p>
            <x-select name="prodi" label="Prodi" :options="App\Models\User::PRODI" required />
            <x-select name="kelas" label="Kelas" :options="array_combine(App\Models\User::KELAS, App\Models\User::KELAS)" required />
            <button class="primary block">Simpan</button>
        </form>
    @elseif (! $open)
        <section class="sheet">
            <p>{{ App\Models\TestAttempt::TITLES[$stage] }} untuk kelasmu belum dibuka. Tunggu arahan guru, lalu muat ulang halaman ini.</p>
            <a class="button" href="{{ route('beranda') }}">Muat ulang</a>
        </section>
    @else
        <p>{{ $stage === 'pre' ? 'Kerjakan tes ini dulu sebelum mulai belajar.' : 'Kerjakan tes ini sebagai penutup kegiatan belajar.' }} Ada 20 soal.</p>
        <section class="sheet">
            <h2>Petunjuk</h2>
            <p>Pilih arti bahasa Indonesia yang paling tepat untuk setiap kata bahasa Inggris di bawah ini. Hanya ada satu jawaban yang paling tepat.</p>
            <p>Jika kamu tidak tahu artinya, pilih “Saya tidak tahu kata ini”. Jangan menebak. Tes ini bukan untuk nilai sekolah.</p>
            <h2>Contoh butir (kata ini bukan bagian dari tes):</h2>
            <p><strong lang="en">book</strong> (kata benda)</p>
            <ol class="letters"><li>Buku</li><li>Pensil</li><li>Meja</li><li>Tas</li><li>Saya tidak tahu kata ini</li></ol>
            <p>Jawaban yang tepat adalah a) Buku. Bila siswa tidak mengetahui arti “book”, siswa memilih e).</p>
        </section>
        <form class="bottom-bar" method="post" action="{{ route('tes.mulai', $stage) }}" data-tunggu="Membuka soal...">
            @csrf
            <button class="primary block">{{ $attempt ? 'Lanjutkan tes' : 'Mulai tes' }}</button>
        </form>
    @endif
</x-app>
