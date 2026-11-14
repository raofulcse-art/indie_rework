<x-layouts.app>
    <section class="team-page-heading">
        <p class="app-kicker">Teams</p>
        <h2>Create a team</h2>
        <p>Give your football community a name to get started.</p>
    </section>

    <section class="team-form-panel" aria-labelledby="team-form-title">
        <h3 id="team-form-title">Team details</h3>
        <form method="POST" action="{{ route('teams.store') }}" class="team-form">
            @csrf

            <div class="team-form-field">
                <label for="name">Team name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus maxlength="255">
                @error('name')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="team-form-actions">
                <a class="team-secondary-link" href="{{ route('dashboard') }}">Cancel</a>
                <button class="team-primary-button" type="submit">Create team</button>
            </div>
        </form>
    </section>
</x-layouts.app>