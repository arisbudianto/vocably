<x-app title="Set Target Baru">
    <h1>Set Target Baru</h1>
    <form method="post" action="{{ route('guru.target.simpan') }}" data-target="{{ route('guru.target.cari') }}">
        @csrf
        <section class="sheet">
            <div class="row">
                <div class="field"><label for="level">Level</label><select id="level" name="level">@foreach (App\Models\VocabWord::LEVELS as $level)<option @selected(old('level') === $level)>{{ $level }}</option>@endforeach</select></div>
                <div class="field grow"><label for="cari">Cari kata</label><input id="cari" type="search" autocomplete="off"></div>
            </div>
            <ul class="words results" data-hasil></ul>
        </section>
        <section class="sheet">
            <h2>Kata target (<span data-jumlah>{{ $selected->count() }}</span>)</h2>
            @error('kata')<p class="field-error">{{ $message }}</p>@enderror
            <ul class="picked" data-pilihan>
                @foreach ($selected as $word)<li><input type="hidden" name="kata[]" value="{{ $word->id }}"><span lang="en">{{ $word->word }}</span><button type="button" aria-label="Hapus {{ $word->word }}">×</button></li>@endforeach
            </ul>
        </section>
        <section class="sheet">
            <div class="row">
                <x-field name="mulai" label="Tanggal mulai" type="date" :value="now()->format('Y-m-d')" required />
                <x-field name="selesai" label="Tanggal selesai" type="date" />
            </div>
            <label class="check"><input type="checkbox" name="tanpa_akhir" value="1" @checked(old('tanpa_akhir'))> Tanpa batas akhir</label>
        </section>
        <div class="bottom-bar"><button class="primary block">Simpan Target Kata</button></div>
    </form>
</x-app>
