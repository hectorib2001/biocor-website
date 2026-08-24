<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_service_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
            $table->string('category'); // ServiceCategory enum: CONSULTATION, STUDY
            // Required only when category = STUDY (rate specific to that study).
            // Null when category = CONSULTATION, since a consulta rate is doctor-wide.
            $table->foreignId('service_id')->nullable()->constrained('services')->restrictOnDelete();
            $table->decimal('doctor_pct', 5, 2);
            $table->decimal('clinic_pct', 5, 2);
            $table->decimal('referral_pct', 5, 2)->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['doctor_id', 'category', 'service_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_service_rates');
    }
};
