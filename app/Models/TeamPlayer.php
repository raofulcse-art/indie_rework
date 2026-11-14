<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamPlayer extends Model
{
    protected $table = 'team_players';

    protected $fillable = [
        'team_id',
        'player_id',
        'squad_number',
        'member_role',
        'membership_status',
        'joined_at',
        'left_at',
        'added_by',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}