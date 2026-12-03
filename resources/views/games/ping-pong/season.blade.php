@extends('layouts.app')

@section('title', $season->name . ' - Ping Pong')
@section('main-class', 'px-4 py-4')

@section('content')
@include('games.ping-pong.partials.chrome', [
    'pageTitle' => $season->name,
    'pageBack' => $highlightId ? '/games/ping-pong/players/' . $highlightId : '/games/ping-pong',
])

@php
    $medals = ['🥇', '🥈', '🥉'];
@endphp

<div class="pph-stage relative rounded-3xl p-4 md:p-7 overflow-x-hidden">
    <section class="pph-panel p-5 md:p-6 max-w-2xl mx-auto">
        <div class="flex items-baseline flex-wrap gap-x-2.5 gap-y-1 mb-1">
            <span class="pph-display text-[22px] tracking-[0.04em] uppercase text-[#f5ecd6]">Singles</span>
            <span class="pph-mono text-[10px] tracking-[0.28em] uppercase text-[#f5ecd6]/45">Final standings · top 10</span>
        </div>
        <p class="pph-mono text-[11px] tracking-[0.1em] uppercase text-[#f5ecd6]/40 mb-4">
            {{ $season->started_at->format('M j, Y') }} – {{ $season->ended_at->format('M j, Y') }} · {{ \App\Games\PingPong\Models\PingPongSeason::MIN_GAMES }}+ games to be ranked
        </p>

        @php
            // ponytail: players deleted since the season ended drop out; ranks stay as computed.
            $rows = $ranking->filter(fn (array $entry) => $players->has($entry['player_id']));
        @endphp

        @if ($rows->isEmpty())
            <p class="pph-mono text-[12px] tracking-[0.14em] uppercase text-[#f5ecd6]/45">Nobody played enough games to be ranked.</p>
        @else
            <div class="flex flex-col gap-2">
                @foreach ($rows as $entry)
                    @php($player = $players[$entry['player_id']])
                    <a href="/games/ping-pong/players/{{ $player->id }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-[12px] no-underline transition border
                              {{ $player->id === $highlightId ? 'border-[#3ec8ff]/50 bg-[#3ec8ff]/[0.08]' : ($entry['rank'] === 1 ? 'border-[#ffd166]/30 bg-[#ffd166]/[0.05]' : 'border-[#f5ecd6]/10 bg-[#f5ecd6]/[0.03]') }}
                              hover:bg-[#f5ecd6]/[0.06] hover:border-[#f5ecd6]/30">
                        <span class="w-8 shrink-0 text-center {{ $entry['rank'] <= 3 ? 'text-[22px] leading-none' : 'pph-mono text-[13px] text-[#f5ecd6]/55 tabular-nums' }}">
                            {{ $medals[$entry['rank'] - 1] ?? '#' . $entry['rank'] }}
                        </span>
                        <x-player-avatar :player="$player" size="md" />
                        <span class="flex-1 min-w-0">
                            <span class="block truncate font-semibold text-[15px] text-[#f5ecd6]">{{ $player->name }}</span>
                            <span class="block pph-mono text-[10px] tracking-[0.12em] uppercase text-[#f5ecd6]/40">{{ $entry['games'] }} games</span>
                        </span>
                        <span class="pph-display text-[20px] tabular-nums text-[#f5ecd6]/85 shrink-0">{{ $entry['elo_rating'] }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
