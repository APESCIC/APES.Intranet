<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('operations_shift_templates', function (Blueprint $table) {
            $table->string('colour', 32)->nullable()->after('ends_at');
            $table->unsignedSmallInteger('break_minutes')->nullable()->after('colour');
        });
    }

    public function down(): void
    {
        Schema::table('operations_shift_templates', function (Blueprint $table) {
            $table->dropColumn(['colour', 'break_minutes']);
        });
    }
};
