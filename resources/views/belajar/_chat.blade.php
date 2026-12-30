@php $kinds = ['tepat' => ['✓', 'Sudah tepat'], 'perbaikan' => ['!', 'Perlu perbaikan'], 'pengingat' => ['i', 'Pengingat']]; @endphp
<ul class="targets" aria-label="Kata target">
    @foreach ($session->targetWords() as $word)
        @php $used = in_array($word, $session->words_used ?? [], true); @endphp
        <li class="{{ $used ? 'used' : '' }}" lang="en">{{ $word }}@if ($used)<span class="sr-only"> sudah dipakai</span>@endif</li>
    @endforeach
</ul>
<div class="chat">
    @forelse ($session->transcript ?? [] as $turn)
        <div class="turn {{ $turn['sender'] }}">
            <p class="bubble" lang="en"><span class="sr-only">{{ $turn['sender'] === 'ai' ? 'AI' : 'Kamu' }}: </span>{{ $turn['text'] }}</p>
            @if ($turn['feedback'] ?? null)
                @php $kind = $turn['kind'] ?? 'pengingat'; @endphp
                <p class="feedback {{ $kind }}"><strong><span aria-hidden="true">{{ $kinds[$kind][0] }}</span> {{ $kinds[$kind][1] }}</strong> {{ $turn['feedback'] }}</p>
            @endif
        </div>
    @empty
        <p class="muted">Mulai cerita baru dengan satu kalimat bahasa Inggris. Pakai salah satu kata target di atas.</p>
    @endforelse
</div>
@if ($session->allWordsUsed())
    <form class="bottom-bar" method="post" action="{{ route('belajar.selesai', $session) }}" data-tunggu="Menyimpan...">
        @csrf<p>Semua kata target sudah terpakai.</p><button class="primary block">Selesai</button>
    </form>
@else
    <form class="bottom-bar composer" method="post" action="{{ route('belajar.giliran', $session) }}" data-chat data-saran="{{ route('belajar.saran', $session) }}">
        @csrf
        <p class="field-error" role="alert" data-error hidden></p>
        @if ($session->pending_suggestion)<p class="suggestion">Coba tulis "<span lang="en">{{ $session->pending_suggestion }}</span>"</p>@endif
        <label class="sr-only" for="teks">Kalimatmu</label>
        <textarea id="teks" name="teks" rows="2" maxlength="500" required placeholder="Tulis kalimatmu..." autocapitalize="sentences"></textarea>
        <div class="actions"><button type="button" data-minta-saran>Saran menulis</button><button class="primary">Kirim</button></div>
    </form>
@endif
