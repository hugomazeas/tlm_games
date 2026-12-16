{{--
    The home's standings for the open tab (`board` in pingPong()): the leader as a hero,
    then everyone else. "This season" lines share one ELO scale (the dashed line is 1200).
--}}
<div class="ph-standings" :class="mode === '2v2' && 'dbl'">

    {{-- No. 1 --}}
    <a class="ph-hero" :href="'/games/ping-pong/players/' + board[0].player_id">
        <div class="ph-hero-who">
            <span class="ph-hero-rank">No. 1</span>
            <span class="ph-hero-name-row">
                <x-player-avatar-js name="board[0].player_name" url="board[0].avatar_url" size="lg" />
                <span class="ph-hero-name" x-text="board[0].player_name"></span>
            </span>
        </div>
        <div class="ph-hero-elo">
            <b x-text="board[0].elo_rating"></b>
            <span>ELO</span>
            <em x-show="board.length > 1" x-text="'+' + (board[0].elo_rating - (board[1]?.elo_rating ?? 0)) + ' over ' + (board[1]?.player_name ?? '')"></em>
        </div>
        <div class="ph-hero-strip">
            <span class="ph-hero-note" x-show="leaderNote()" x-text="leaderNote()"></span>
            <span class="ph-hero-trend">
                <span x-html="spark(board[0].player_id, 150, 34)"></span>
                <small x-text="seasonChange(board[0].player_id)"></small>
            </span>
            <span class="ph-hero-form">
                <span class="ph-cells">
                    <template x-for="(r, j) in (board[0].last_10 || [])" :key="j"><i :class="r === 'W' ? 'w' : 'l'"></i></template>
                </span>
                <small x-text="formText(board[0])"></small>
            </span>
        </div>
    </a>

    {{-- No. 2 and No. 3 --}}
    <div class="ph-podium" x-show="board.length > 1">
        <template x-for="(entry, k) in board.slice(1, 3)" :key="entry.player_id">
            <a class="ph-pod" :class="'p' + (k + 2)" :href="'/games/ping-pong/players/' + entry.player_id">
                <span class="ph-pod-rank" x-text="'No. ' + (k + 2)"></span>
                <span class="ph-pod-who">
                    <x-player-avatar-js name="entry.player_name" url="entry.avatar_url" size="md" />
                    <span class="ph-pod-name" x-text="entry.player_name"></span>
                    <template x-if="entry.rank_delta">
                        <span class="ph-delta" :class="entry.rank_delta > 0 ? 'up' : 'down'"
                              :title="(entry.rank_delta > 0 ? 'Up ' : 'Down ') + Math.abs(entry.rank_delta) + ' since the start of the day'"
                              x-text="(entry.rank_delta > 0 ? '▲' : '▼') + Math.abs(entry.rank_delta)"></span>
                    </template>
                </span>
                <span class="ph-pod-elo">
                    <b x-text="entry.elo_rating"></b>
                    <small x-text="'−' + (board[k].elo_rating - entry.elo_rating) + ' to ' + board[k].player_name"></small>
                </span>
                <span class="ph-pod-strip">
                    <span x-html="spark(entry.player_id, 110, 28)"></span>
                    <span class="ph-cells">
                        <template x-for="(r, j) in (entry.last_10 || [])" :key="j"><i :class="r === 'W' ? 'w' : 'l'"></i></template>
                    </span>
                    <span class="ph-streak" :class="entry.win_streak > 0 ? 'w' : 'l'"
                          x-show="entry.win_streak > 0 || entry.losing_streak > 0"
                          x-text="entry.win_streak > 0 ? 'W' + entry.win_streak : 'L' + entry.losing_streak"></span>
                    <small x-show="entry.win_rate_30d !== null" x-text="entry.win_rate_30d + '% in 30 d'"></small>
                </span>
            </a>
        </template>
    </div>

    {{-- Column names (wide screens) --}}
    <div class="ph-row ph-head" x-show="board.length > 3">
        <span></span>
        <span></span>
        <span>ELO</span>
        <span title="ELO day by day this season, everyone on the same scale; the dashed line is 1200">This season</span>
        <span>Last 10</span>
        <span title="Win rate over the last 30 days (all-time below)">Won · 30 d</span>
        <span x-show="mode !== '2v2'" title="Days ended at #1 this season (wins over the #1 · title defenses)">At #1</span>
        <span x-show="mode !== '2v2'" title="Workdays with a match: last 7 days (last 30 below)">Present</span>
    </div>

    <template x-for="(entry, n) in board.slice(3)" :key="entry.player_id">
        <a class="ph-row" :href="'/games/ping-pong/players/' + entry.player_id">
            <span class="ph-rank" x-text="String(n + 4).padStart(2, '0')"></span>

            {{-- Name + places moved since the start of the day --}}
            <span class="ph-who">
                <x-player-avatar-js name="entry.player_name" url="entry.avatar_url" size="md" />
                <span class="ph-name" x-text="entry.player_name"></span>
                <template x-if="entry.rank_delta">
                    <span class="ph-delta" :class="entry.rank_delta > 0 ? 'up' : 'down'"
                          :title="(entry.rank_delta > 0 ? 'Up ' : 'Down ') + Math.abs(entry.rank_delta) + ' since the start of the day'"
                          x-text="(entry.rank_delta > 0 ? '▲' : '▼') + Math.abs(entry.rank_delta)"></span>
                </template>
            </span>

            <span class="ph-elo">
                <b x-text="entry.elo_rating"></b>
                <small :title="(board[n + 2].elo_rating - entry.elo_rating) + ' behind ' + board[n + 2].player_name"
                       x-text="'−' + (board[n + 2].elo_rating - entry.elo_rating)"></small>
            </span>

            <span class="ph-trend" x-html="spark(entry.player_id, 120, 30)"></span>

            <span class="ph-form">
                <span class="ph-cells">
                    <template x-for="(r, j) in (entry.last_10 || [])" :key="j"><i :class="r === 'W' ? 'w' : 'l'"></i></template>
                </span>
                <span class="ph-streak" :class="entry.win_streak > 0 ? 'w' : 'l'"
                      x-show="entry.win_streak > 0 || entry.losing_streak > 0"
                      :title="entry.win_streak > 0 ? 'Won the last ' + entry.win_streak : 'Lost the last ' + entry.losing_streak"
                      x-text="entry.win_streak > 0 ? 'W' + entry.win_streak : 'L' + entry.losing_streak"></span>
            </span>

            <span class="ph-pct">
                <b x-text="entry.win_rate_30d === null ? '—' : entry.win_rate_30d + '%'"></b>
                <small x-text="entry.win_rate + '% · ' + entry.wins + '–' + entry.losses"></small>
            </span>

            <span class="ph-top1" x-show="mode !== '2v2'">
                <b :class="entry.days_on_top > 0 && 'on'" x-text="entry.days_on_top > 0 ? entry.days_on_top + (entry.days_on_top === 1 ? ' day' : ' days') : '—'"></b>
                <small x-show="entry.champion_beats || entry.title_defenses"
                       x-text="entry.champion_beats + ' beat · ' + entry.title_defenses + ' def'"></small>
            </span>

            <span class="ph-pres" x-show="mode !== '2v2'">
                <b x-text="entry.office_7d + '%'"></b>
                <small x-text="entry.office_30d + '% · 30 d'"></small>
            </span>
        </a>
    </template>
</div>
