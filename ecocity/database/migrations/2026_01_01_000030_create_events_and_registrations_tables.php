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
            $table->foreignId('direction_id')
                ->constrained('directions')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('title', 150);
            $table->text('description');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('address', 255);
            $table->unsignedInteger('max_participants');
            $table->dateTime('registration_starts_at');
            $table->dateTime('registration_ends_at');
            $table->enum('status', [
                'draft',
                'registration_open',
                'registration_closed',
                'completed',
                'cancelled',
            ])->default('draft');
            $table->string('image_thumb', 255)->nullable();
            $table->string('image_full', 255)->nullable();
            $table->text('cancel_reason')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index('status');
            $table->index('starts_at');
            $table->index('registration_ends_at');
            $table->index(['status', 'starts_at']);
            $table->index(['direction_id', 'status']);
        });

        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_max_participants CHECK (max_participants > 0)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_dates CHECK (ends_at > starts_at)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_registration_dates CHECK (registration_ends_at >= registration_starts_at)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_registration_before_start CHECK (registration_ends_at <= starts_at)');

        Schema::create('event_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')
                ->constrained('events')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->boolean('is_system')->default(false);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('comment')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['event_id', 'created_at']);
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')
                ->constrained('events')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('team_id')
                ->constrained('teams')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('registered_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->enum('status', [
                'confirmed',
                'waitlisted',
                'cancelled_by_team',
                'excluded_by_admin',
                'cancelled_event',
                'waitlist_expired',
            ]);
            $table->unsignedInteger('participants_count');
            $table->dateTime('waitlisted_at')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->text('exclusion_reason')->nullable();
            $table->string('active_event_team_key', 64)
                ->nullable()
                ->storedAs("IF(status IN ('confirmed', 'waitlisted'), CONCAT(event_id, ':', team_id), NULL)")
                ->unique('event_registrations_active_event_team_unique');
            $table->timestamps();

            $table->index(['event_id', 'status']);
            $table->index(['team_id', 'status']);
            $table->index(['event_id', 'status', 'waitlisted_at', 'id'], 'er_waitlist_fifo_idx');
        });

        DB::statement('ALTER TABLE event_registrations ADD CONSTRAINT chk_event_registrations_participants_count CHECK (participants_count > 0)');

        Schema::create('event_registration_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_registration_id')
                ->constrained('event_registrations')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->boolean('attended')->nullable();
            $table->dateTime('attendance_marked_at')->nullable();
            $table->foreignId('attendance_marked_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->timestamps();

            $table->unique(['event_registration_id', 'user_id'], 'erp_registration_user_unique');
            $table->index(['user_id', 'attended']);
            $table->index('attended');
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
