<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 100);
            $table->string('email');
            $table->string('phone', 20);
            $table->enum('participation_format', ['individual', 'team']);
            $table->string('team_name', 100)->nullable();
            $table->foreignId('direction_id')
                ->constrained('directions')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->json('preferred_times');
            $table->text('comment')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->dateTime('reviewed_at')->nullable();
            $table->foreignId('created_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('active_pending_email')
                ->nullable()
                ->storedAs("IF(status = 'pending', email, NULL)")
                ->unique('volunteer_applications_pending_email_unique');
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('email');
            $table->index('created_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_applications');
    }
};
