<x-app :title="'Soal '.$number">
    <div class="heading"><strong>{{ App\Models\TestAttempt::TITLES[$stage] }}</strong><span class="muted">Soal {{ $number }} dari {{ $total }}</span></div>
    <progress max="{{ $total }}" value="{{ count($attempt->answers) }}" aria-label="Soal yang sudah dijawab"></progress>
    <form method="post" action="{{ route('tes.soal', [$stage, $number]) }}" data-tunggu="Menyimpan...">
        @csrf
        <fieldset class="sheet question">
            <legend class="sr-only">Pilih arti kata {{ $item['word'] }}</legend>
            <p><strong class="word" lang="en">{{ $item['word'] }}</strong> <span class="muted">({{ $item['posLabel'] }})</span></p>
            @foreach ($options as $id => $text)
                <label class="choice"><input type="radio" name="jawaban" value="{{ $id }}" required @checked($answer === $id)><span>{{ chr(96 + $loop->iteration) }})</span><span>{{ $text }}</span></label>
            @endforeach
            @error('jawaban')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        </fieldset>
        <div class="bottom-bar actions">
            @if ($number > 1)<a class="button" href="{{ route('tes.soal', [$stage, $number - 1]) }}">Sebelumnya</a>@endif
            <button class="primary">Simpan dan lanjut</button>
        </div>
    </form>
</x-app>
