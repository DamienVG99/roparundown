<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bibliotheek van vaste items die de eindredactie zelf aanmaakt.
        Schema::create('fixed_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('fixed'); // ItemType: fixed, news_nos, news_rr
            $table->unsignedInteger('default_duration_seconds');
            $table->text('description')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('hour_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('hour_template_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hour_template_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('type'); // ItemType
            $table->foreignId('fixed_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title')->nullable();
            $table->unsignedInteger('duration_seconds');
            // Alleen voor nieuws: minuut binnen het uur waarop het (semi-vast) hoort te beginnen.
            $table->unsignedSmallInteger('anchor_minute')->nullable();
            $table->timestamps();
        });

        // Eén rij per uitzenduur in het draaiboek.
        Schema::create('rundown_hours', function (Blueprint $table) {
            $table->id();
            $table->dateTime('starts_at')->unique();
            $table->foreignId('hour_template_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('callers', function (Blueprint $table) {
            $table->id();
            // Luci Live toont niet wie er belt: de regie kiest de verslaggever zelf.
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('line')->nullable(); // Luci Live-lijn, bijv. "2"
            $table->string('location')->nullable();
            $table->string('topic')->nullable();
            $table->text('dj_note')->nullable();
            $table->string('status')->default('waiting'); // CallerStatus
            $table->timestamps();
        });

        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('context')->nullable();
            $table->string('location')->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->string('status')->default('uploading'); // SubmissionStatus
            $table->timestamps();
        });

        // Eén ingestuurd item kan meerdere bestanden hebben.
        Schema::create('submission_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->string('upload_key')->unique(); // id van de hervatbare upload
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->unsignedBigInteger('received_bytes')->default(0);
            $table->string('disk')->default('local');
            $table->string('path')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('upload_status')->default('pending'); // UploadStatus
            $table->timestamps();
        });

        Schema::create('rundown_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rundown_hour_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('type'); // ItemType
            $table->string('title');
            $table->text('note')->nullable(); // notitie van de regie voor DJ/presentator
            $table->unsignedInteger('planned_duration_seconds');
            $table->string('status')->default('planned'); // ItemStatus
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();

            // Semi-vaste ankers (nieuws): richttijd en hoeveel ervoor of erna nog goed is.
            $table->dateTime('anchor_at')->nullable();
            $table->unsignedInteger('anchor_window_seconds')->nullable();

            $table->foreignId('fixed_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('caller_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('submission_id')->nullable()->constrained()->nullOnDelete();

            // Nieuwslezer en de lengte die hij of zij zelf opgeeft.
            $table->foreignId('news_reader_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('reader_duration_seconds')->nullable();
            $table->dateTime('reader_ready_at')->nullable();

            $table->timestamps();
            $table->index(['rundown_hour_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rundown_items');
        Schema::dropIfExists('submission_files');
        Schema::dropIfExists('submissions');
        Schema::dropIfExists('callers');
        Schema::dropIfExists('rundown_hours');
        Schema::dropIfExists('hour_template_slots');
        Schema::dropIfExists('hour_templates');
        Schema::dropIfExists('fixed_items');
    }
};
