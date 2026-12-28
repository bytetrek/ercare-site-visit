<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * One inspection of a facility: the report. It starts as a draft,
     * becomes "open" when submitted with issues, and "closed" when
     * no open issues are left.
     */
    public function up(): void
    {
        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained('locations');
            // The evaluator: the user who does the inspection.
            $table->foreignId('user_id')->constrained('users');
            $table->date('inspection_date');
            // 'draft', 'open' or 'closed'.
            $table->string('status')->default('draft');
            $table->text('additional_notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inspections');
    }
};
