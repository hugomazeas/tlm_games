{{--
    One side of the table screen (the playing screen): name(s), who serves, the score, the
    +/− buttons and the ELO preview. $side is 'left' (red) or 'right' (blue).
--}}
@php
    $teammate = 'team_'.$side.'_player2';
@endphp
<div class="tb-side tb-{{ $side }}" data-table-side="{{ $side }}"
     :class="{ 'is-2v2': mode === '2v2', 'is-serving': isServing('{{ $side }}'), 'is-point': tableMoment()?.side === '{{ $side }}' }">
    <template x-if="matchLightColors">
        <div class="tb-light" :style="`background:${matchLightColors.{{ $side }}};box-shadow:0 0 14px ${matchLightColors.{{ $side }}}`" title="This side's light colour"></div>
    </template>

    {{-- Name(s), photo beside each so nothing below moves --}}
    <template x-if="mode === '1v1'">
        <div class="tb-player">
            <x-player-avatar-js name="match.player_{{ $side }}?.name" url="match.player_{{ $side }}?.avatar_url" size="scoreboard" class="tb-avatar" />
            <div class="tb-name" x-text="match.player_{{ $side }}?.name || ''"></div>
        </div>
    </template>
    <template x-if="mode === '2v2'">
        <div class="tb-team">
            <div class="tb-player" :class="isPlayerServing(match.player_{{ $side }}_id) ? 'is-server' : 'is-partner'">
                <x-player-avatar-js name="match.player_{{ $side }}?.name" url="match.player_{{ $side }}?.avatar_url" size="scoreboard" class="tb-avatar" />
                <div class="tb-name" x-text="match.player_{{ $side }}?.name || ''"></div>
            </div>
            <div class="tb-player" :class="isPlayerServing(match.{{ $teammate }}_id) ? 'is-server' : 'is-partner'">
                <x-player-avatar-js name="match.{{ $teammate }}?.name" url="match.{{ $teammate }}?.avatar_url" size="scoreboard" class="tb-avatar" />
                <div class="tb-name" x-text="match.{{ $teammate }}?.name || ''"></div>
            </div>
        </div>
    </template>

    <div class="tb-serve" :class="{ 'invisible': !isServing('{{ $side }}') }">
        <span class="tb-ball"></span>Serving
    </div>

    {{-- A new element per score, so each change pops --}}
    <div class="tb-score" data-table-score>
        <template x-for="score in [match.player_{{ $side }}_score ?? 0]" :key="'{{ $side }}-' + score">
            <span class="tb-digits" x-text="score"></span>
        </template>
    </div>

    <div class="tb-buttons" x-show="!readOnly">
        <button type="button" class="tb-btn is-minus" @click="updateScore('{{ $side }}', 'decrement')" aria-label="Take a point back">−</button>
        <button type="button" class="tb-btn is-plus" @click="updateScore('{{ $side }}', 'increment')" aria-label="Add a point">+</button>
    </div>

    <div class="tb-elo">@include('games.ping-pong.partials.elo-preview', ['side' => $side])</div>
</div>
