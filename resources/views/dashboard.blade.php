<x-layouts.app>
    <section class="menu-heading">
        <p class="app-kicker">Main menu</p>
        <h2>Welcome back, {{ auth()->user()->name }}.</h2>
        <p>Choose an area to continue with your football community.</p>
    </section>

    <nav class="permission-menu" aria-label="Available features">
        @foreach (config('dashboard.features') as $feature)
            @php
                $isTeamCreation = $feature['permission'] === 'create team';
                $isTeamJoining = $feature['permission'] === 'join team';
                $canShowFeature = $isTeamCreation
                    ? ($team || $canCreateTeam)
                    : ($isTeamJoining
                        ? (auth()->user()->can('join team') && ! $team)
                        : auth()->user()->can($feature['permission']));
            @endphp

            @if ($canShowFeature)
                @php
                    $featureTitle = $isTeamCreation && $team ? 'Browse your team' : $feature['title'];
                    $featureAction = $isTeamCreation && $team ? 'Browse your team' : $feature['action'];
                    $featureUrl = $isTeamCreation && $team ? route('teams.show', $team) : ($isTeamCreation ? route('teams.create') : route('dashboard'));
                @endphp
                <section class="permission-group permission-group--{{ $feature['style'] }}">
                    <div class="permission-group-icon" aria-hidden="true">{!! $feature['icon'] !!}</div>
                    <div>
                        <p class="permission-group-label">{{ $feature['section'] }}</p>
                        <h3>{{ $featureTitle }}</h3>
                        <p>{{ $feature['description'] }}</p>
                    </div>
                    <a class="permission-group-link" href="{{ $featureUrl }}">{{ $featureAction }} <span aria-hidden="true">&rarr;</span></a>
                </section>
            @endcan
        @endforeach
    </nav>

    @if (! $team && ! auth()->user()->canAny(collect(config('dashboard.features'))->pluck('permission')->all()))
        <p class="empty-menu">No features are currently assigned to your account.</p>
    @endif
</x-layouts.app>
