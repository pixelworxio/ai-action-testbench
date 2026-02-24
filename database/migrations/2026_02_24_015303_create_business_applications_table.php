<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('company_name');
            $table->string('dba')->nullable();
            $table->string('industry');
            $table->string('website')->nullable();
            $table->string('phone');
            $table->string('address_line_1');
            $table->string('address_line_2')->nullable();
            $table->string('city');
            $table->string('state');
            $table->string('postal_code');
            $table->string('country')->default('US');
            $table->string('business_license_number')->nullable();
            $table->string('insurance_provider')->nullable();
            $table->string('contact_name');
            $table->string('contact_email');
            $table->string('contact_phone');
            $table->date('contact_dob');
            $table->string('heard_via')->nullable();
            $table->string('referred_by')->nullable();
            $table->string('previous_platform')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_applications');
    }
};
