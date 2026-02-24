<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_feature_usages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('account_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('feature');
            $table->string('metric');
            $table->decimal('value', 10, 2);
            $table->string('period');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_feature_usages');
    }
};
