<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organisation_units', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('name');
            $table->foreignId('parent_id')->nullable()->constrained('organisation_units')->nullOnDelete();
            $table->foreignId('usual_site_id')->nullable()->constrained('organisation_units')->nullOnDelete();
            $table->string('default_rota_label')->nullable();
            $table->boolean('is_default_for_new_members')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['type', 'name']);
            $table->index('is_default_for_new_members');
        });

        Schema::create('organisation_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('organisation_unit_id')->constrained('organisation_units')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'ended_at']);
            $table->index(['organisation_unit_id', 'ended_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organisation_memberships');
        Schema::dropIfExists('organisation_units');
    }
};
