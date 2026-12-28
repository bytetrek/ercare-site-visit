<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A copy of each checklist question asked in one inspection, with its
     * answer and explanation. Because it is a copy, later checklist edits
     * never change an inspection that has already started.
     *
     * Same shape as checklist_questions: a row with sub-questions
     * (parent_id) is a group and has no answer of its own.
     */
    public function up(): void
    {
        Schema::create('inspection_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_id')->constrained('inspections')->cascadeOnDelete();
            $table->foreignId('checklist_section_id')->constrained('checklist_sections');
            // The checklist question this row was copied from.
            $table->foreignId('checklist_question_id')->constrained('checklist_questions');
            $table->foreignId('parent_id')->nullable()->constrained('inspection_questions')->cascadeOnDelete();
            $table->string('text');
            $table->boolean('creates_issue')->default(true);
            // 'yes', 'no', 'na' or null (not answered yet).
            $table->string('answer')->nullable();
            $table->text('explanation')->nullable();
            $table->unsignedInteger('sort_order');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inspection_questions');
    }
};
