<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTeamRequest;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', Team::class);

        return view('teams.create');
    }

    public function store(StoreTeamRequest $request): RedirectResponse
    {
        $user = $request->user();

        $team = DB::transaction(function () use ($request, $user): Team {
            $team = Team::create([
                'name' => $request->validated('name'),
                'created_by' => $user->id,
            ]);

            $team->staffMemberships()->create([
                'user_id' => $user->id,
                'role' => 'owner',
                'added_by' => $user->id,
            ]);

            return $team;
        });

        return to_route('teams.show', $team);
    }

    public function show(Request $request, Team $team): View
    {
        Gate::forUser($request->user())->authorize('view', $team);

        $team->load([
            'staff',
            'players.user',
        ]);

        return view('teams.show', compact('team'));
    }
}