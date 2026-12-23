<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_approval_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->unsignedInteger('cycle');
            $table->unsignedInteger('sequence');
            $table->string('label');
            $table->string('role_required');
            $table->string('status')->default('pending')->index();
            $table->foreignId('acted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('comments')->nullable();
            $table->timestamp('acted_at')->nullable();
            $table->timestamps();

            $table->unique(['content_id', 'cycle', 'sequence']);
            $table->index(['content_id', 'cycle', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_approval_steps');
    }
};
