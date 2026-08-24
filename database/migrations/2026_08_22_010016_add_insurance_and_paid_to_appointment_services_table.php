<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->foreignId('insurance_id')->nullable()->after('service_id')->constrained('insurances')->nullOnDelete();
            $table->boolean('paid')->default(false)->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->dropConstrainedForeignId('insurance_id');
            $table->dropColumn('paid');
        });
    }
};
