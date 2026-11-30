<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hiring_vacancies', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('role_type');
            $table->text('description')->nullable();
            $table->string('status')->default('open');
            $table->date('closes_on')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('hiring_candidates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->timestamps();
        });

        Schema::create('hiring_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vacancy_id')->constrained('hiring_vacancies')->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('hiring_candidates')->cascadeOnDelete();
            $table->string('stage')->default('applied');
            $table->string('external_source')->nullable();
            $table->string('external_id')->nullable();
            $table->timestamps();

            $table->unique(['vacancy_id', 'candidate_id']);
        });

        Schema::create('hiring_application_stage_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('hiring_applications')->cascadeOnDelete();
            $table->string('from_stage')->nullable();
            $table->string('to_stage');
            $table->text('note')->nullable();
            $table->foreignId('actor_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('hiring_application_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('hiring_applications')->cascadeOnDelete();
            $table->text('body');
            $table->foreignId('actor_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('hiring_interviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('hiring_applications')->cascadeOnDelete();
            $table->dateTime('scheduled_at');
            $table->string('location')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hiring_interviews');
        Schema::dropIfExists('hiring_application_notes');
        Schema::dropIfExists('hiring_application_stage_events');
        Schema::dropIfExists('hiring_applications');
        Schema::dropIfExists('hiring_candidates');
        Schema::dropIfExists('hiring_vacancies');
    }
};
