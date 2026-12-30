<x-app title="Tambah Kosakata">
    <h1>Tambah Kosakata</h1>
    <form method="post" action="{{ route('guru.kosakata.simpan') }}" data-tunggu="Menyimpan...">
        @csrf
        <section class="sheet">
            <x-field name="word" label="Kata bahasa Inggris" maxlength="100" autocomplete="off" required />
            <div class="field"><label for="level">Level</label><select id="level" name="level">@foreach (App\Models\VocabWord::LEVELS as $level)<option @selected(old('level') === $level)>{{ $level }}</option>@endforeach</select></div>
        </section>
        <section class="sheet" data-makna>
            <h2>Makna</h2>
            <p class="muted">Makna pertama tampil di daftar kata. Kosongkan terjemahan kalau mau dibuatkan AI.</p>
            @foreach (old('makna', [[]]) as $i => $meaning)
                <div class="row" data-baris>
                    <div class="field"><label>Jenis kata <select name="makna[{{ $loop->index }}][pos]">@foreach (App\Models\WordMeaning::POS as $pos)<option @selected(($meaning['pos'] ?? '') === $pos)>{{ $pos }}</option>@endforeach</select></label></div>
                    <div class="field grow"><label>Terjemahan <input name="makna[{{ $loop->index }}][translation]" maxlength="255" value="{{ $meaning['translation'] ?? '' }}"></label></div>
                    <button type="button" class="link danger" data-hapus>Hapus</button>
                </div>
            @endforeach
            <button type="button" data-tambah>Tambah makna</button>
        </section>
        <section class="sheet">@include('guru._topik', ['chosen' => old('topik', [])])</section>
        <div class="bottom-bar"><button class="primary block">Simpan Kata</button></div>
    </form>
</x-app>
