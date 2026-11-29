<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_organisation_records', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 40);
            $table->string('title');
            $table->string('counterparty')->nullable();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->timestamp('expiry_reminded_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['kind', 'ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_organisation_records');
    }
};
