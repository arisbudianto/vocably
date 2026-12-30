@props(['status'])
@if ($status)<span class="badge {{ $status }}">{{ $status === 'mastered' ? 'Mastered' : 'Difficult' }}</span>@endif
