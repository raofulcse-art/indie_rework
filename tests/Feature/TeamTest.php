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

class TeamTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_player_can_open_the_create_team_page(): void
    {
        $this->seed(DatabaseSeeder::class);
        $player = User::where('email', 'test@example.com')->firstOrFail();
        $player->markEmailAsVerified();

        $response = $this->actingAs($player)->get(route('teams.create'));

        $response->assertOk();
        $response->assertSeeText('Create a team');
    }

    public function test_creating_a_team_assigns_the_creator_as_owner(): void
    {
        $this->seed(DatabaseSeeder::class);
        $player = User::where('email', 'test@example.com')->firstOrFail();
        $player->markEmailAsVerified();

        $response = $this->actingAs($player)->post(route('teams.store'), [
            'name' => 'Northside United',
        ]);

        $team = Team::where('name', 'Northside United')->firstOrFail();

        $response->assertRedirectToRoute('teams.show', ['team' => $team]);
        $this->assertDatabaseHas('team_staff', [
            'team_id' => $team->id,
            'user_id' => $player->id,
            'role' => 'owner',
        ]);
    }

    public function test_a_team_name_must_be_unique(): void
    {
        $this->seed(DatabaseSeeder::class);
        $player = User::where('email', 'test@example.com')->firstOrFail();
        $player->markEmailAsVerified();
        Team::create([
            'name' => 'Northside United',
            'created_by' => $player->id,
        ]);

        $response = $this->actingAs($player)->from(route('teams.create'))->post(route('teams.store'), [
            'name' => 'Northside United',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertSame(1, Team::where('name', 'Northside United')->count());
    }

    public function test_team_name_uniqueness_is_case_insensitive(): void
    {
        $this->seed(DatabaseSeeder::class);
        $player = User::where('email', 'test@example.com')->firstOrFail();
        $player->markEmailAsVerified();
        Team::create([
            'name' => 'Northside United',
            'created_by' => $player->id,
        ]);

        $response = $this->actingAs($player)->from(route('teams.create'))->post(route('teams.store'), [
            'name' => 'northside united',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_a_user_with_staff_membership_cannot_create_a_team(): void
    {
        $this->seed(DatabaseSeeder::class);
        $player = User::where('email', 'test@example.com')->firstOrFail();
        $player->markEmailAsVerified();
        $team = Team::create([
            'name' => 'Existing Team',
            'created_by' => $player->id,
        ]);
        TeamStaff::create([
            'team_id' => $team->id,
            'user_id' => $player->id,
            'role' => 'owner',
        ]);

        $response = $this->actingAs($player)->get(route('teams.create'));

        $response->assertForbidden();
    }

    public function test_a_player_with_an_active_roster_membership_cannot_create_a_team(): void
    {
        $this->seed(DatabaseSeeder::class);
        $playerUser = User::where('email', 'test@example.com')->firstOrFail();
        $playerUser->markEmailAsVerified();
        $teamOwner = User::factory()->create();
        $team = Team::create([
            'name' => 'Existing Team',
            'created_by' => $teamOwner->id,
        ]);
        $player = Player::create([
            'user_id' => $playerUser->id,
            'full_name' => $playerUser->name,
            'created_by' => $teamOwner->id,
        ]);
        TeamPlayer::create([
            'team_id' => $team->id,
            'player_id' => $player->id,
            'member_role' => 'player',
            'membership_status' => 'active',
            'joined_at' => now()->toDateString(),
            'added_by' => $teamOwner->id,
        ]);

        $response = $this->actingAs($playerUser)->get(route('teams.create'));

        $response->assertForbidden();
    }

    public function test_a_team_member_can_browse_the_team_overview(): void
    {
        $this->seed(DatabaseSeeder::class);
        $player = User::where('email', 'test@example.com')->firstOrFail();
        $player->markEmailAsVerified();
        $team = Team::create([
            'name' => 'Northside United',
            'created_by' => $player->id,
        ]);
        TeamStaff::create([
            'team_id' => $team->id,
            'user_id' => $player->id,
            'role' => 'owner',
        ]);

        $response = $this->actingAs($player)->get(route('teams.show', $team));

        $response->assertOk();
        $response->assertSeeText('Northside United');
        $response->assertSeeText('Owner');
    }

    public function test_an_unrelated_user_cannot_browse_a_team_overview(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teamOwner = User::where('email', 'test@example.com')->firstOrFail();
        $unrelatedUser = User::factory()->create();
        $team = Team::create([
            'name' => 'Northside United',
            'created_by' => $teamOwner->id,
        ]);

        $response = $this->actingAs($unrelatedUser)->get(route('teams.show', $team));

        $response->assertForbidden();
    }
}