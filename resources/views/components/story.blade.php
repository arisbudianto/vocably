@props(['session'])
@php
    $links = $session->words->mapWithKeys(fn ($word) => [$word->word => route('kata.show', $word)]);
    $html = '';
    foreach (App\Support\StoryMarkers::parse($session->story_content) as $segment) {
        $html .= $segment['type'] === 'text' || ! isset($links[$segment['word']])
            ? e($segment['text'])
            : '<a class="marked" data-kamus href="'.e($links[$segment['word']]).'">'.e($segment['text']).'</a>';
    }
@endphp
<p class="story" lang="en">{!! $html !!}</p>
