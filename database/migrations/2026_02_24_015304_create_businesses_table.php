<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_application_id')->constrained('business_applications')->cascadeOnDelete();
            $table->enum('status', ['pending', 'reviewing', 'approved', 'flagged', 'rejected'])->default('pending');
            $table->json('ai_due_diligence')->nullable();
            $table->json('ai_business_validation')->nullable();
            $table->json('ai_kyc_assessment')->nullable();
            $table->json('ai_usage_analysis')->nullable();
            $table->timestamp('ai_usage_analyzed_at')->nullable();
            $table->string('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
