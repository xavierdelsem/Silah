<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lookup table for meals and their ingredients
        Schema::create('meals', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->json('ingredients'); // Structure: [['name' => 'Eggs', 'category' => 'Dairy'], ...]
            $table->timestamps();
        });

        // Meal Plan Calendar
        Schema::create('meal_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meal_id')->constrained()->cascadeOnDelete();
            $table->date('planned_at');
            $table->timestamps();
        });

        // Smart Grocery List
        Schema::create('shopping_list_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('category')->default('General');
            $table->boolean('is_bought')->default(false);
            $table->timestamps();
        });

        // Bounty Board (Global Tasks)
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->foreignId('claimed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('status')->default('open'); // open, in-progress, completed
            $table->timestamps();
        });

        // Personal Agendas (Private)
        Schema::create('personal_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->boolean('is_completed')->default(false);
            $table->timestamps();
        });

        // Privacy-First Safe Zones
        Schema::create('safe_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->integer('radius_meters')->default(100);
            $table->timestamps();
        });

        // The Digital Vault
        Schema::create('vault_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->string('original_name');
            $table->string('encrypted_path');
            $table->timestamps();
        });

        // Global Reminder Board (Shared)
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->string('body');
            $table->timestamps();
        });

        // Retro Message Board
        Schema::create('family_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('content');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_messages');
        Schema::dropIfExists('reminders');
        Schema::dropIfExists('vault_items');
        Schema::dropIfExists('safe_zones');
        Schema::dropIfExists('personal_tasks');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('shopping_list_items');
        Schema::dropIfExists('meal_plans');
        Schema::dropIfExists('meals');
    }
};