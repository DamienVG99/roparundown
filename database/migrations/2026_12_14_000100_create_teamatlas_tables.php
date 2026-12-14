<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_routes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // De route van een verslaggever (nullable: studio-accounts hebben geen route).
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('team_route_id')->nullable()->constrained('team_routes')->nullOnDelete();
        });

        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_route_id')->nullable()->constrained('team_routes')->nullOnDelete();
            $table->string('name');
            $table->string('hometown')->nullable();
            $table->string('start_number')->nullable();
            $table->text('description')->nullable();
            $table->string('website')->nullable();
            $table->text('notes')->nullable(); // intern, voor de redactie
            $table->string('captain_name')->nullable();
            $table->string('captain_phone')->nullable();
            $table->string('captain_email')->nullable();
            $table->string('captain_photo_path')->nullable();
            $table->timestamps();
        });

        Schema::create('team_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->dateTime('starts_at');
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->bigInteger('amount_cents')->nullable();
            $table->boolean('is_highlight')->default(false); // door de redactie gekozen "grootste event"
            $table->timestamps();
        });

        Schema::create('team_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->bigInteger('amount_cents');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['team_id', 'year']);
        });

        Schema::create('team_passages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('checkpoint');
            $table->dateTime('expected_at');
            $table->dateTime('actual_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('team_cheque_handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->dateTime('scheduled_at');
            $table->string('location')->nullable();
            $table->bigInteger('amount_cents')->nullable();
            $table->dateTime('handed_over_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('team_stories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('member_name');
            $table->string('title');
            $table->text('body');
            $table->string('label')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('team_history_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('title');
            $table->text('body')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_history_entries');
        Schema::dropIfExists('team_stories');
        Schema::dropIfExists('team_cheque_handovers');
        Schema::dropIfExists('team_passages');
        Schema::dropIfExists('team_results');
        Schema::dropIfExists('team_events');
        Schema::dropIfExists('teams');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('team_route_id');
        });
        Schema::dropIfExists('team_routes');
    }
};
