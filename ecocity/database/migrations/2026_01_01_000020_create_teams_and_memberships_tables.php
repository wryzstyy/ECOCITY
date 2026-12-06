<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('normalized_name', 50);
            $table->dateTime('disbanded_at')->nullable();
            $table->string('active_normalized_name', 50)
                ->nullable()
                ->storedAs('IF(disbanded_at IS NULL, normalized_name, NULL)')
                ->unique('teams_active_normalized_name_unique');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index('name');
            $table->index('disbanded_at');
        });

        Schema::create('team_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')
                ->constrained('teams')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->boolean('is_captain')->default(false);
            $table->dateTime('joined_at');
            $table->dateTime('left_at')->nullable();
            $table->string('leave_reason', 64)->nullable();
            $table->unsignedBigInteger('active_user_id')
                ->nullable()
                ->storedAs('IF(left_at IS NULL, user_id, NULL)')
                ->unique('team_memberships_active_user_unique');
            $table->unsignedBigInteger('active_captain_team_id')
                ->nullable()
                ->storedAs('IF(left_at IS NULL AND is_captain = 1, team_id, NULL)')
                ->unique('team_memberships_active_captain_team_unique');
            $table->timestamps();

            $table->index(['team_id', 'left_at']);
            $table->index(['user_id', 'left_at']);
            $table->index('joined_at');
        });

        Schema::create('team_join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')
                ->constrained('teams')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->enum('status', ['pending', 'approved', 'rejected', 'withdrawn', 'cancelled'])
                ->default('pending');
            $table->text('comment')->nullable();
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->dateTime('reviewed_at')->nullable();
            $table->string('active_pending_key', 64)
                ->nullable()
                ->storedAs("IF(status = 'pending', CONCAT(team_id, ':', user_id), NULL)")
                ->unique('team_join_requests_active_pending_unique');
            $table->timestamps();

            $table->index(['team_id', 'status']);
            $table->index(['user_id', 'status']);
            $table->index(['team_id', 'user_id', 'status', 'reviewed_at'], 'tjr_cooldown_idx');
        });

        Schema::create('team_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')
                ->constrained('teams')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->char('token_hash', 64)->unique('team_invitations_token_hash_unique');
            $table->unsignedInteger('max_uses');
            $table->unsignedInteger('uses_count')->default(0);
            $table->dateTime('expires_at');
            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'created_at']);
            $table->index('expires_at');
        });

        DB::statement('ALTER TABLE team_invitations ADD CONSTRAINT chk_team_invitations_max_uses CHECK (max_uses > 0)');
        DB::statement('ALTER TABLE team_invitations ADD CONSTRAINT chk_team_invitations_uses_count CHECK (uses_count <= max_uses)');
    }

    public function down(): void
    {
        Schema::dropIfExists('team_invitations');
        Schema::dropIfExists('team_join_requests');
        Schema::dropIfExists('team_memberships');
        Schema::dropIfExists('teams');
    }
};
