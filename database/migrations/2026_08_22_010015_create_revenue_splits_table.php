<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revenue_splits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_service_id')->unique()->constrained('appointment_services')->cascadeOnDelete();

            // Denormalized dimensions so future financial reports don't need joins.
            $table->foreignId('doctor_id')->constrained('doctors')->restrictOnDelete();
            $table->foreignId('service_id')->constrained('services')->restrictOnDelete();
            $table->string('category'); // ServiceCategory enum snapshot
            $table->foreignId('insurance_id')->nullable()->constrained('insurances')->nullOnDelete();

            // Snapshot of the price and percentages actually applied at completion time.
            // Rate config (doctor_service_rates) can change later without affecting this row.
            $table->decimal('price', 10, 2);
            $table->decimal('doctor_pct', 5, 2);
            $table->decimal('clinic_pct', 5, 2);
            $table->decimal('referral_pct', 5, 2);
            $table->decimal('doctor_amount', 10, 2);
            $table->decimal('clinic_amount', 10, 2);
            $table->decimal('referral_amount', 10, 2);
            $table->string('referral_name')->nullable();

            $table->timestamp('completed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revenue_splits');
    }
};
