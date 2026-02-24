<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('account_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('subject');
            $table->string('status');
            $table->string('sentiment')->nullable();
            $table->timestamp('created_at');
            $table->timestamp('resolved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_support_tickets');
    }
};
