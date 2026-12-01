<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ping_pong_seasons', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            // The final leaderboard, saved when the season ends: {"1v1": [{player_id, rank, elo_rating}], "2v2": [...]}
            $table->json('standings')->nullable();
            $table->timestamps();
        });

        // A season's reset is written to the change log with no match.
        Schema::table('ping_pong_rating_changes', function (Blueprint $table) {
            $table->foreignId('match_id')->nullable()->change();
        });

        // Everything played so far is season 1 (deploys don't seed).
        DB::table('ping_pong_seasons')->insert([
            'name' => 'Season 1',
            'started_at' => DB::table('ping_pong_matches')->min('ended_at') ?? now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('ping_pong_rating_changes')->whereNull('match_id')->delete();

        Schema::table('ping_pong_rating_changes', function (Blueprint $table) {
            $table->foreignId('match_id')->nullable(false)->change();
        });

        Schema::dropIfExists('ping_pong_seasons');
    }
};
