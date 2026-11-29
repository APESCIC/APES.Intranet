<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agreement_templates', function (Blueprint $table) {
            $table->id();
            $table->string('member_type', 40);
            $table->string('title');
            $table->timestamps();

            $table->unique('member_type');
        });

        Schema::create('agreement_template_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agreement_template_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version_number');
            $table->string('version_label', 20);
            $table->longText('body_html');
            $table->text('change_note')->nullable();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at');
            $table->timestamps();

            $table->unique(
                ['agreement_template_id', 'version_number'],
                'agreement_template_versions_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agreement_template_versions');
        Schema::dropIfExists('agreement_templates');
    }
};
