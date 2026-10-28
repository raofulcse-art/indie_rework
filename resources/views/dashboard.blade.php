<x-layouts.app>
    <section class="menu-heading">
        <p class="app-kicker">Main menu</p>
        <h2>Welcome back, {{ auth()->user()->name }}.</h2>
        <p>Choose an area to continue with your football community.</p>
    </section>

    <nav class="permission-menu" aria-label="Available features">
        @foreach (config('dashboard.features') as $feature)
            @can($feature['permission'])
                <section class="permission-group permission-group--{{ $feature['style'] }}">
                    <div class="permission-group-icon" aria-hidden="true">{!! $feature['icon'] !!}</div>
                    <div>
                        <p class="permission-group-label">{{ $feature['section'] }}</p>
                        <h3>{{ $feature['title'] }}</h3>
                        <p>{{ $feature['description'] }}</p>
                    </div>
                    <a class="permission-group-link" href="{{ route('dashboard') }}">{{ $feature['action'] }} <span aria-hidden="true">&rarr;</span></a>
                </section>
            @endcan
        @endforeach
    </nav>

    @if (! auth()->user()->canAny(collect(config('dashboard.features'))->pluck('permission')->all()))
        <p class="empty-menu">No features are currently assigned to your account.</p>
    @endif
</x-layouts.app>
