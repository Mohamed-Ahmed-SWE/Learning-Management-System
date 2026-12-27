<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One submission for each student and assignment, even if two requests arrive together.
     */
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->unique(['assignment_id', 'student_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropUnique(['assignment_id', 'student_id']);
        });
    }
};
