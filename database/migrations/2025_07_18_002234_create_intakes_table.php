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
        Schema::create('intakes', function (Blueprint $table) {
            $table->id();

            // Client Information
            $table->string('client_name');
            $table->string('client_email');
            $table->string('client_phone');
            $table->string('company_name');

            // Project Overview
            $table->string('project_name');
            $table->text('project_description');
            $table->enum('project_type', ['website', 'web_app', 'mobile_app', 'e_commerce', 'other']);
            $table->enum('project_size', ['small', 'medium', 'large', 'enterprise'])->nullable();

            // Technical Requirements
            $table->text('required_features')->nullable(); // Array of features
            $table->text('integrations')->nullable(); // Third-party integrations
            $table->text('technical_notes')->nullable();

            // User Roles & Actors
            $table->json('actors')->nullable(); // Array of user types and their permissions
            $table->text('user_flow_notes')->nullable();

            // Design & Branding
            $table->boolean('has_existing_branding')->default(false);
            $table->text('design_preferences')->nullable();
            $table->json('reference_sites')->nullable(); // URLs of reference sites

            // Timeline & Budget
            $table->date('desired_launch_date')->nullable();
            $table->enum('timeline_flexibility', ['strict', 'flexible', 'very_flexible'])->default('flexible');
            $table->decimal('budget', 10, 2)->nullable();
            $table->string('currency')->default('EUR');
            $table->decimal('ai_estimated_price', 10, 2)->nullable(); // Based on the project details AI will also estimate what a fair price would be, this is a rough estimate and not a final price
            $table->enum('budget_range', ['under_5k', '5k_15k', '15k_50k', '50k_plus'])->nullable();

            // Additional Information
            $table->text('additional_notes')->nullable();

            // accepted by customer
            $table->boolean('accepted_by_customer')->default(false);

            // AI Processing
            $table->json('ai_response')->nullable();
            $table->timestamp('ai_processed_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('intakes');
    }
};
