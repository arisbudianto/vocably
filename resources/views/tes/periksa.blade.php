<x-app title="Periksa jawaban">
    @php $missing = $attempt->firstUnanswered(); @endphp
    <h1>Periksa jawaban</h1>
    <p>{{ $missing ? 'Masih ada soal yang belum dijawab. Pilih nomornya untuk menjawab.' : 'Semua soal sudah dijawab. Pilih nomor kalau mau mengganti jawaban. Setelah tes diselesaikan, jawaban tidak bisa diganti.' }}</p>
    <ol class="numbers">
        @foreach ($attempt->items as $row)
            @php $answered = isset($attempt->answers[$row['id']]); @endphp
            <li><a class="{{ $answered ? 'answered' : '' }}" href="{{ route('tes.soal', [$stage, $loop->iteration]) }}">{{ $loop->iteration }}<span class="sr-only">{{ $answered ? ' sudah dijawab' : ' belum dijawab' }}</span></a></li>
        @endforeach
    </ol>
    @if ($missing)
        <div class="bottom-bar"><a class="button primary block" href="{{ route('tes.soal', [$stage, $missing]) }}">Jawab soal {{ $missing }}</a></div>
    @else
        <form class="bottom-bar" method="post" action="{{ route('tes.selesai', $stage) }}" data-tunggu="Menyimpan...">@csrf<button class="primary block">Selesaikan tes</button></form>
    @endif
</x-app>
