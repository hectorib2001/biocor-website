<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->decimal('coaseguro_amount', 10, 2)->nullable()->after('paid');
            $table->boolean('coaseguro_paid')->default(false)->after('coaseguro_amount');
        });
    }

    public function down(): void
    {
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->dropColumn(['coaseguro_amount', 'coaseguro_paid']);
        });
    }
};
