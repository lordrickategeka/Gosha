<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->foreignId('service_category_id')->nullable()->after('customer_id')->constrained('service_categories')->nullOnDelete();
            $table->foreignId('service_type_id')->nullable()->after('service_category_id')->constrained('service_types')->nullOnDelete();
            $table->index(['service_category_id', 'service_type_id']);
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropForeign(['service_type_id']);
            $table->dropForeign(['service_category_id']);
            $table->dropIndex(['service_category_id', 'service_type_id']);
            $table->dropColumn(['service_type_id', 'service_category_id']);
        });
    }
};
