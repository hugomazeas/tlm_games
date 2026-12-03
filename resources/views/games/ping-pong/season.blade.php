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
    <p class="pph-mono text-[11px] tracking-[0.18em] uppercase text-[#f5ecd6]/45 mb-5">
        Final standings · {{ $season->started_at->format('M j, Y') }} – {{ $season->ended_at->format('M j, Y') }}
    </p>

    <div class="grid gap-5 md:grid-cols-2">
        @foreach (['1v1' => 'Singles', '2v2' => 'Doubles'] as $mode => $label)
            <section class="pph-panel p-5 md:p-6">
                <div class="flex items-baseline gap-2.5 mb-4">
                    <span class="pph-display text-[22px] tracking-[0.04em] uppercase text-[#f5ecd6]">{{ $label }}</span>
                    <span class="pph-mono text-[10px] tracking-[0.28em] uppercase text-[#f5ecd6]/45">Final ELO</span>
                </div>

                @php
                    // ponytail: players deleted since the season ended drop out; ranks stay as saved.
                    $rows = collect($season->standings[$mode] ?? [])->filter(fn (array $standing) => $players->has($standing['player_id']));
                @endphp

                @if ($rows->isEmpty())
                    <p class="pph-mono text-[12px] tracking-[0.14em] uppercase text-[#f5ecd6]/45">No {{ strtolower($label) }} played this season.</p>
                @else
                    <div class="flex flex-col gap-2">
                        @foreach ($rows as $standing)
                            @php($player = $players[$standing['player_id']])
                            <a href="/games/ping-pong/players/{{ $player->id }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-[12px] no-underline transition border
                                      {{ $player->id === $highlightId ? 'border-[#3ec8ff]/50 bg-[#3ec8ff]/[0.08]' : ($standing['rank'] === 1 ? 'border-[#ffd166]/30 bg-[#ffd166]/[0.05]' : 'border-[#f5ecd6]/10 bg-[#f5ecd6]/[0.03]') }}
                                      hover:bg-[#f5ecd6]/[0.06] hover:border-[#f5ecd6]/30">
                                <span class="w-8 shrink-0 text-center {{ $standing['rank'] <= 3 ? 'text-[22px] leading-none' : 'pph-mono text-[13px] text-[#f5ecd6]/55 tabular-nums' }}">
                                    {{ $medals[$standing['rank'] - 1] ?? '#' . $standing['rank'] }}
                                </span>
                                <x-player-avatar :player="$player" size="md" />
                                <span class="flex-1 min-w-0 truncate font-semibold text-[15px] text-[#f5ecd6]">{{ $player->name }}</span>
                                <span class="pph-display text-[20px] tabular-nums text-[#f5ecd6]/85 shrink-0">{{ $standing['elo_rating'] }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach
    </div>
</div>
@endsection
