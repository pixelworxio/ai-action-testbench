<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->string('company_name');
            $table->string('plan');
            $table->integer('seats');
            $table->decimal('mrr', 8, 2);
            $table->integer('days_since_last_login');
            $table->integer('open_support_tickets');
            $table->boolean('has_overdue_invoice')->default(false);
            $table->integer('months_subscribed');
            $table->json('ai_risk_assessment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
