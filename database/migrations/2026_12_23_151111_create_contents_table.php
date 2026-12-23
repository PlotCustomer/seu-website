<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('type')->index(); // mark_sheet, press_release, profile
            $table->string('status')->default('draft')->index(); // draft, submitted, in_review, approved, rejected
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->json('fields')->nullable();
            $table->string('faculty')->nullable();
            $table->string('department')->nullable();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('current_level')->default(0);
            $table->unsignedInteger('current_round')->default(1);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contents');
    }
};
