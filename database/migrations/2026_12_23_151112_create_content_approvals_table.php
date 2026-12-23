<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->unsignedInteger('round')->default(1);
            $table->unsignedInteger('level');
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->string('status')->default('pending'); // pending, approved, rejected, waiting
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('comment')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['content_id', 'round', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_approvals');
    }
};
