<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rota_rosters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_unit_id')->constrained('organisation_units')->cascadeOnDelete();
            $table->string('label', 120)->nullable();
            $table->foreignId('operations_site_id')->nullable()->constrained('operations_sites')->nullOnDelete();
            $table->timestamps();

            $table->unique('organisation_unit_id');
        });

        Schema::create('rota_roster_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rota_roster_id')->constrained('rota_rosters')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('added_at');
            $table->timestamp('removed_at')->nullable();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('removed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('auto_added')->default(false);
            $table->boolean('never_auto_add_again')->default(false);
            $table->timestamps();

            $table->index(['rota_roster_id', 'user_id', 'removed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rota_roster_members');
        Schema::dropIfExists('rota_rosters');
    }
};
