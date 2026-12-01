<?php

namespace App\Games\PingPong\Models;

use App\Models\Player;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PingPongRatingChange extends Model
{
    protected $table = 'ping_pong_rating_changes';

    protected $fillable = ['player_id', 'match_id', 'mode', 'type', 'rating_change'];

    protected function casts(): array
    {
        return [
            'rating_change' => 'integer',
        ];
    }

    /**
     * This season's changes: since ELO last started over, its reset rows left out.
     * The season starts at 1200, so 1200 + their running sum is the season's ELO.
     */
    public function scopeCurrentSeason(Builder $query): void
    {
        $resetAt = PingPongSeason::lastResetAt();

        $query->where('type', '!=', 'season_reset')
            ->when($resetAt, fn (Builder $query) => $query->where('created_at', '>=', $resetAt));
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(PingPongMatch::class, 'match_id');
    }
}
