@props(['type' => 'episode', 'height' => 232])
@php
    $sourceUrl = $type === 'show' ? \App\Support\Spotify::showUrl() : (\App\Support\Spotify::episodeUrl() ?? \App\Support\Spotify::showUrl());
    $embedUrl = \App\Support\Spotify::embedUrl($sourceUrl);
@endphp

@if($embedUrl)
    {{-- Spotify's player is heavy, so it only loads when the visitor taps play (loadSpotifyPlayer in the layout) --}}
    <button type="button"
            onclick="loadSpotifyPlayer(this)"
            data-spotify-src="{{ $embedUrl }}"
            data-spotify-height="{{ $height }}"
            style="height: {{ (int) $height }}px"
            {{ $attributes->merge(['class' => 'spotify-facade group w-full rounded-[18px] bg-[#181818] text-white text-left p-5 flex items-center gap-4 overflow-hidden relative cursor-pointer']) }}
            aria-label="Play Roars, Scribbles, Bows and Laces on Spotify">
        <span class="absolute -right-10 -bottom-12 w-40 h-40 rounded-full bg-[#1DB954]/20 blur-2xl"></span>
        <span class="relative w-14 h-14 rounded-full bg-[#1DB954] text-black flex items-center justify-center text-3xl flex-shrink-0 group-hover:scale-105 transition"><i class="bi bi-play-fill ml-0.5"></i></span>
        <span class="relative min-w-0">
            <span class="block font-bold text-[15px] leading-tight">Roars, Scribbles, Bows &amp; Laces</span>
            <span class="block text-[12px] text-white/60 mt-1"><i class="bi bi-spotify text-[#1DB954]"></i> Tap to play on Spotify</span>
        </span>
    </button>
@else
    <div {{ $attributes->merge(['class' => 'w-full rounded-[18px] bg-white/10 border border-white/15 p-5 flex flex-wrap items-center gap-4']) }}>
        <span class="w-12 h-12 rounded-full bg-[#1DB954] text-white flex items-center justify-center text-2xl flex-shrink-0"><i class="bi bi-spotify"></i></span>
        <div class="min-w-[180px] flex-1">
            <p class="font-bold text-sm">Spotify Audio Channel</p>
            <p class="text-xs opacity-70">Listen to "Roars, Scribbles, Bows &amp; Laces" by PD.</p>
        </div>
        <a href="{{ \App\Support\Spotify::listenUrl() }}" target="_blank" rel="noopener" class="h-10 px-4 rounded-full bg-[#1DB954] text-white text-xs font-bold flex items-center justify-center gap-1.5 flex-shrink-0 max-sm:w-full">Open Spotify App <i class="bi bi-box-arrow-up-right"></i></a>
    </div>
@endif
