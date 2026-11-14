<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('player_account_link_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained('players')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('initiated_by')->constrained('users');
            $table->enum('status', ['pending', 'accepted', 'rejected', 'cancelled', 'expired']);
            $table->timestamp('expires_at');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('team_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('invited_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('invited_by')->constrained('users');
            $table->enum('status', ['pending', 'accepted', 'rejected', 'cancelled', 'expired']);
            $table->timestamp('expires_at');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'invited_user_id', 'status']);
        });

        Schema::create('tournaments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('tournament_teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained('tournaments')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('added_by')->constrained('users');
            $table->timestamps();

            $table->unique(['tournament_id', 'team_id']);
        });

        Schema::create('football_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->nullable()->constrained('tournaments')->nullOnDelete();
            $table->foreignId('home_team_id')->constrained('teams');
            $table->foreignId('away_team_id')->constrained('teams');
            $table->dateTime('scheduled_at')->nullable();
            $table->string('round_name', 100)->nullable();
            $table->string('venue')->nullable();
            $table->enum('match_status', [
                'scheduled',
                'awaiting_results',
                'partially_submitted',
                'published',
                'disputed',
                'postponed',
                'cancelled',
            ]);
            $table->unsignedSmallInteger('published_home_score')->nullable();
            $table->unsignedSmallInteger('published_away_score')->nullable();
            $table->foreignId('winner_team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['home_team_id', 'away_team_id']);
        });

        Schema::create('match_result_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('football_match_id')->constrained('football_matches')->cascadeOnDelete();
            $table->foreignId('submitted_by_team_id')->constrained('teams');
            $table->foreignId('submitted_by_user_id')->constrained('users');
            $table->unsignedSmallInteger('home_score');
            $table->unsignedSmallInteger('away_score');
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->unique(
                ['football_match_id', 'submitted_by_team_id'],
                'match_result_submissions_match_team_unique'
            );
        });

        Schema::create('match_result_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('football_match_id')->constrained('football_matches')->cascadeOnDelete();
            $table->foreignId('performed_by')->constrained('users');
            $table->enum('action', [
                'dispute_resolved',
                'admin_published',
                'result_corrected',
                'result_cancelled',
            ]);
            $table->unsignedSmallInteger('previous_home_score')->nullable();
            $table->unsignedSmallInteger('previous_away_score')->nullable();
            $table->unsignedSmallInteger('new_home_score')->nullable();
            $table->unsignedSmallInteger('new_away_score')->nullable();
            $table->text('reason');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_result_actions');
        Schema::dropIfExists('match_result_submissions');
        Schema::dropIfExists('football_matches');
        Schema::dropIfExists('tournament_teams');
        Schema::dropIfExists('tournaments');
        Schema::dropIfExists('team_invitations');
        Schema::dropIfExists('player_account_link_requests');
    }
};