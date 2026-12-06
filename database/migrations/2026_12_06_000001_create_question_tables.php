<?php

use App\Support\DefaultQuestions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_sections', function (Blueprint $table) {
            $table->id();
            $table->string('title', 500);
            $table->unsignedInteger('position');
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_section_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->unsignedInteger('position');
            $table->unsignedTinyInteger('legacy_slot')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shareholder_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shareholder_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->string('answer', 100);
            $table->timestamps();

            $table->unique(['shareholder_id', 'question_id']);
        });

        DefaultQuestions::install();
    }

    public function down(): void
    {
        Schema::dropIfExists('shareholder_responses');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('question_sections');
    }
};
