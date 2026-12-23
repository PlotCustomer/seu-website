<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mark_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->unique()->constrained('contents')->cascadeOnDelete();
            $table->string('student_name');
            $table->string('student_number', 50);
            $table->string('programme');
            $table->string('course');
            $table->string('unit_code', 50);
            $table->string('unit_title')->nullable();
            $table->decimal('marks', 5, 2);
            $table->string('grade', 10);
            $table->string('semester', 50);
            $table->string('academic_year', 20);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mark_sheets');
    }
};
