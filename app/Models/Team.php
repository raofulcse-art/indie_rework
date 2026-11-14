<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'logo',
        'description',
        'created_by',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function staffMemberships(): HasMany
    {
        return $this->hasMany(TeamStaff::class);
    }

    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_staff')
            ->withPivot('role', 'added_by')
            ->withTimestamps();
    }

    public function players(): BelongsToMany
    {
        return $this->belongsToMany(Player::class, 'team_players')
            ->withPivot([
                'squad_number',
                'member_role',
                'membership_status',
                'joined_at',
                'left_at',
                'added_by',
            ])
            ->withTimestamps();
    }
}