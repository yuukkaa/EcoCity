<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->foreignId('area_id')->constrained('areas')->restrictOnDelete()->cascadeOnUpdate();
            $table->text('description');
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->string('location', 255);
            $table->unsignedInteger('max_participants');
            $table->dateTime('registration_starts_at');
            $table->dateTime('registration_ends_at')->index();
            $table->string('status', 32)->default('draft')->index();
            $table->text('cancellation_reason')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('thumb_path', 255)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->timestamps();

            $table->index(['status', 'starts_at']);
            $table->index(['area_id', 'status']);
        });

        DB::statement('
            ALTER TABLE events
            ADD CONSTRAINT chk_events_max_participants CHECK (max_participants > 0),
            ADD CONSTRAINT chk_events_ends_after_starts CHECK (ends_at > starts_at),
            ADD CONSTRAINT chk_events_reg_ends_after_starts CHECK (registration_ends_at >= registration_starts_at)
        ');

        Schema::create('event_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->boolean('is_system')->default(false);
            $table->text('comment')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('event_id');
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('team_id')->constrained('teams')->restrictOnDelete()->restrictOnUpdate();
            $table->string('status', 32)->index();
            $table->unsignedInteger('team_size')->default(0);
            $table->text('reason')->nullable();
            $table->timestamp('waitlisted_at', 6)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'status']);
            $table->index(['team_id', 'status']);
            $table->index(['event_id', 'status', 'waitlisted_at']);
        });

        DB::statement("
            ALTER TABLE event_registrations
            ADD COLUMN active_reg_key VARCHAR(64)
            GENERATED ALWAYS AS (
                IF(status IN ('confirmed', 'waitlisted'), CONCAT(event_id, ':', team_id), NULL)
            ) STORED,
            ADD UNIQUE KEY event_registrations_active_unique (active_reg_key)
        ");

        Schema::create('event_registration_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('event_registrations')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->boolean('attended')->default(false);
            $table->timestamp('marked_at')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamps();

            $table->unique(['registration_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_registration_participants');
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('event_status_histories');
        Schema::dropIfExists('events');
    }
};
