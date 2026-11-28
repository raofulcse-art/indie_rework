<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Models\Team;
use App\Models\TeamPlayer;
use App\Models\TeamStaff;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_player_sees_only_features_for_their_permissions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $player = User::where('email', 'test@example.com')->firstOrFail();
        $player->markEmailAsVerified();

        $response = $this->actingAs($player)->get('/dashboard');

        $response->assertOk();
        $response->assertSeeText('Create a team');
        $response->assertSeeText('Join a team');
        $response->assertDontSeeText('Create a tournament');
        $response->assertDontSeeText('Resolve a dispute');
    }

    public function test_admin_sees_every_seeded_feature(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'raoful.edu@gmail.com')->firstOrFail();

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();

        foreach (config('dashboard.features') as $feature) {
            $response->assertSeeText($feature['title']);
        }
    }

    public function test_team_staff_sees_browse_team_instead_of_join_team(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $user->markEmailAsVerified();
        $team = Team::create([
            'name' => 'Northside United',
            'created_by' => $user->id,
        ]);
        TeamStaff::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'role' => 'owner',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSeeText('Browse your team');
        $response->assertDontSeeText('Find a team');
    }

    public function test_active_player_sees_browse_team_instead_of_join_team(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $user->markEmailAsVerified();
        $owner = User::factory()->create();
        $team = Team::create([
            'name' => 'Northside United',
            'created_by' => $owner->id,
        ]);
        $player = Player::create([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'created_by' => $owner->id,
        ]);
        TeamPlayer::create([
            'team_id' => $team->id,
            'player_id' => $player->id,
            'member_role' => 'player',
            'membership_status' => 'active',
            'joined_at' => now()->toDateString(),
            'added_by' => $owner->id,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSeeText('Browse your team');
        $response->assertDontSeeText('Find a team');
    }
}