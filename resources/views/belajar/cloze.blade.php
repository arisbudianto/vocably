@php
    $checked = $session->cloze_result !== null;
    $answers = old('jawaban', $session->cloze_answers ?? []);
    $index = 0;
    $html = '';
    foreach ($segments as $segment) {
        if ($segment['type'] === 'text' || ! $segment['blank']) {
            $html .= e($segment['text']);
            continue;
        }
        $answer = $answers[$index] ?? '';
        $state = $checked ? ($session->cloze_result[$segment['word']] ? 'right' : 'wrong') : '';
        $label = 'Bagian kosong '.($index + 1).($checked ? ($state === 'right' ? ', benar' : ', salah') : '');
        $html .= '<select required name="jawaban['.$index.']" class="'.$state.'" aria-label="'.$label.'"><option value="">Pilih kata</option>';
        foreach ($session->cloze_options as $option) {
            $html .= '<option value="'.e($option).'"'.($option === $answer ? ' selected' : '').'>'.e($option).'</option>';
        }
        $html .= '</select>';
        $index++;
    }
    $wrong = $checked ? count(array_filter($session->cloze_result, fn ($correct) => ! $correct)) : 0;
@endphp
<x-app title="Cloze Test" :phase="2">
    <h1>Cloze Test</h1>
    @if (! $checked)
        <p class="notice info">Pilih kata yang tepat untuk setiap bagian yang kosong.</p>
    @elseif ($wrong)
        <p class="notice warning" role="status">{{ $wrong }} jawaban masih salah. Ganti jawabannya lalu periksa lagi, atau lanjut dengan jawaban ini.</p>
    @else
        <p class="notice success" role="status">Semua jawaban benar.</p>
    @endif
    @error('jawaban.*')<p class="notice error" role="alert">{{ $message }}</p>@enderror
    <form method="post" action="{{ route('belajar.cloze', $session) }}" data-tunggu="Memeriksa...">
        @csrf
        <article class="sheet"><h2 class="story-title">{{ $session->story_title }}</h2><p class="story cloze" lang="en">{!! $html !!}</p></article>
        <div class="bottom-bar">
            <button class="{{ $checked ? '' : 'primary' }} block">{{ $checked ? 'Periksa Lagi' : 'Periksa Jawaban' }}</button>
            @if ($checked)<button class="primary block" name="lanjut" value="1">Lanjut ke Co-Write</button>@endif
        </div>
    </form>
</x-app>
