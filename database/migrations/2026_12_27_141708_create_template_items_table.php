<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The questions of the inspection checklist. A question with a
     * parent_item_id is a sub-item. Questions are never deleted, only
     * retired (is_active = false), because past inspections point at them.
     */
    public function up(): void
    {
        Schema::create('template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_section_id')->constrained('template_sections');
            $table->foreignId('parent_item_id')->nullable()->constrained('template_items');
            $table->string('measure_text');
            $table->boolean('creates_issue')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('template_items');
    }
};
