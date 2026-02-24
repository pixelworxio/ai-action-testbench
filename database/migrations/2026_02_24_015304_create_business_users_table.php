<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('account_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('role');
            $table->timestamp('last_active_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_users');
    }
};
