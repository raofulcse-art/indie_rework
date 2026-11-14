<x-layouts.app>
    <section class="team-page-heading">
        <p class="app-kicker">Team overview</p>
        <h2>{{ $team->name }}</h2>
        <p>{{ $team->description ?: 'Your team staff and players.' }}</p>
    </section>

    <div class="team-overview-grid">
        <section class="team-list-panel" aria-labelledby="team-staff-title">
            <div class="team-list-heading">
                <p class="app-kicker">Leadership</p>
                <h3 id="team-staff-title">Team staff</h3>
            </div>
            @forelse ($team->staff as $staff)
                <div class="team-member-row">
                    <div>
                        <strong>{{ $staff->name }}</strong>
                        <span>{{ $staff->email }}</span>
                    </div>
                    <span class="team-role">{{ ucfirst($staff->pivot->role) }}</span>
                </div>
            @empty
                <p class="team-empty-state">No staff members have been added.</p>
            @endforelse
        </section>

        <section class="team-list-panel" aria-labelledby="team-players-title">
            <div class="team-list-heading">
                <p class="app-kicker">Roster</p>
                <h3 id="team-players-title">Team players</h3>
            </div>
            @forelse ($team->players as $player)
                <div class="team-member-row">
                    <div>
                        <strong>{{ $player->full_name }}</strong>
                        <span>{{ ucfirst($player->pivot->membership_status) }}</span>
                    </div>
                    <span class="team-role">{{ ucfirst($player->pivot->member_role) }}</span>
                </div>
            @empty
                <p class="team-empty-state">No players have been added yet.</p>
            @endforelse
        </section>
    </div>
</x-layouts.app>