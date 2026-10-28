<?php

namespace Tests\Feature;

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
}