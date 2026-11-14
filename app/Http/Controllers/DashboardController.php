<?php

namespace App\Http\Controllers;

use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $team = $user->staffTeams()->first();

        if ($team === null && $user->player !== null) {
            $team = $user->player->activeTeams()->first();
        }

        return view('dashboard', [
            'team' => $team,
            'canCreateTeam' => $user->can('create', Team::class),
        ]);
    }
}