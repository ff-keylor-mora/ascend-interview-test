<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Weekly template: several shifts per weekday allowed. Times are "HH:MM" in the pantry timezone.
        Schema::create('weekly_shifts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('weekday')->index(); // 0 = Sunday … 6 = Saturday (Carbon::dayOfWeek)
            $table->string('opens_at', 5);
            $table->string('closes_at', 5);
            $table->string('note', 120)->nullable();
            $table->timestamps();
        });

        // A specific date that replaces the weekly template (holiday, special opening…).
        Schema::create('schedule_overrides', function (Blueprint $table): void {
            $table->id();
            $table->date('date')->unique();
            $table->boolean('is_closed')->default(false);
            $table->string('note', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('override_shifts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('schedule_override_id')->constrained()->cascadeOnDelete();
            $table->string('opens_at', 5);
            $table->string('closes_at', 5);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('override_shifts');
        Schema::dropIfExists('schedule_overrides');
        Schema::dropIfExists('weekly_shifts');
    }
};
