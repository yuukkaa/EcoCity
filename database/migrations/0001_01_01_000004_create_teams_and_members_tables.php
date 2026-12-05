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
            $table->text('description')->nullable();
            $table->boolean('is_disbanded')->default(false)->index();
            $table->timestamp('disbanded_at')->nullable();
            $table->timestamps();

            $table->index('name');
        });

        DB::statement("
            ALTER TABLE teams
            ADD COLUMN active_name_key VARCHAR(50)
            GENERATED ALWAYS AS (
                IF(is_disbanded = 0, LOWER(REGEXP_REPLACE(TRIM(name), '[[:space:]]+', ' ')), NULL)
            ) STORED,
            ADD UNIQUE KEY teams_active_name_key_unique (active_name_key)
        ");

        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('is_captain')->default(false);
            $table->timestamp('joined_at');
            $table->timestamp('left_at')->nullable()->index();
            $table->string('leave_reason', 64)->nullable();
            $table->timestamps();

            $table->index(['team_id', 'left_at']);
            $table->index(['user_id', 'left_at']);
        });

        DB::statement('
            ALTER TABLE team_members
            ADD COLUMN active_user_id BIGINT UNSIGNED
            GENERATED ALWAYS AS (IF(left_at IS NULL, user_id, NULL)) STORED,
            ADD UNIQUE KEY team_members_active_user_unique (active_user_id),
            ADD COLUMN active_captain_team_id BIGINT UNSIGNED
            GENERATED ALWAYS AS (IF(left_at IS NULL AND is_captain = 1, team_id, NULL)) STORED,
            ADD UNIQUE KEY team_members_active_captain_unique (active_captain_team_id)
        ');

        Schema::create('team_join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('status', 32)->index();
            $table->text('comment')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['team_id', 'status']);
            $table->index(['user_id', 'status']);
            $table->index(['team_id', 'user_id', 'status']);
        });

        Schema::create('team_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->char('token_hash', 64)->unique();
            $table->unsignedInteger('max_uses');
            $table->unsignedInteger('uses_count')->default(0);
            $table->timestamp('expires_at')->index();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index('team_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_invites');
        Schema::dropIfExists('team_join_requests');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('teams');
    }
};
