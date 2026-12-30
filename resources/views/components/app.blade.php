@props(['title', 'phase' => null, 'wide' => false])
@php
    $user = auth()->user();
    $links = match (true) {
        $user === null => [],
        $user->isTeacher() => ['guru.target' => 'Target Kata', 'guru.kosakata' => 'Kosakata', 'guru.tes' => 'Tes'],
        default => ['siswa.dashboard' => 'Belajar', 'riwayat' => 'Riwayat'],
    };
    // Selama tes, menu lain disembunyikan karena memang belum bisa dibuka.
    $inTest = request()->routeIs('tes.*');
    $activeLink = match (true) {
        request()->routeIs('riwayat*') => 'riwayat',
        request()->routeIs('guru.kosakata*') => 'guru.kosakata',
        request()->routeIs('guru.tes*') => 'guru.tes',
        request()->routeIs('guru.*') => 'guru.target',
        request()->routeIs('password', 'profil') => null,
        default => 'siswa.dashboard',
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1B1F5C">
    <meta name="description" content="Belajar kosakata bahasa Inggris lewat cerita.">
    <title>{{ $title }} | Vocably</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
<body>
<header class="cover">
    <div class="cover-bar">
        <a class="brand" href="{{ route('beranda') }}">Vocably</a>
        @if ($links)
            @unless ($inTest)
            <nav aria-label="Navigasi utama">
                @foreach ($links as $route => $label)
                    <a href="{{ route($route) }}" @if ($activeLink === $route) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            @endunless
            <details class="account">
                <summary>{{ Str::limit($user->name, 18) }}</summary>
                <div>
                    @if ($user->prodi)<span>Kelas {{ $user->kelas }} {{ $user->prodi }}</span>@endif
                    @unless ($user->isTeacher())<a href="{{ route('profil') }}">Edit profil</a>@endunless
                    <a href="{{ route('password') }}">Ganti password</a>
                    <form method="post" action="{{ route('keluar') }}">@csrf<button class="link">Keluar</button></form>
                </div>
            </details>
        @endif
    </div>
    @if ($phase)
        <ol class="stepper">
            @foreach (['Membaca', 'Cloze Test', 'Co-Write'] as $step)
                <li class="{{ $loop->iteration < $phase ? 'done' : '' }}" @if ($loop->iteration === $phase) aria-current="step" @endif>
                    <span>{{ $loop->iteration < $phase ? '✓' : $loop->iteration }}</span>{{ $step }}
                </li>
            @endforeach
        </ol>
    @endif
</header>
<main class="{{ $wide ? 'wide' : '' }}">
    @if (session('status'))<p class="notice success" role="status">{{ session('status') }}</p>@endif
    @if (session('error'))<p class="notice error" role="alert">{{ session('error') }}</p>@endif
    {{ $slot }}
</main>
<dialog id="kamus" aria-label="Detail kata"><button type="button" class="close" aria-label="Tutup">×</button><div class="dialog-body"></div></dialog>
</body>
</html>
