<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('project_id')->constrained('projects');
            $table->foreignId('task_id')->nullable()->constrained('tasks');
            $table->datetime('start_time');
            $table->datetime('end_time')->nullable();
            $table->integer('duration')->nullable(); // in seconds
            $table->text('description')->nullable();
            $table->boolean('is_manual')->default(false);
            $table->boolean('is_running')->default(false);
            $table->json('activity_data')->nullable(); // for storing app/website usage
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('time_entries');
    }
};
