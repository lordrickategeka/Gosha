<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_types', function (Blueprint $table) {
            $table->foreignId('service_category_id')->nullable()->after('id')->constrained('service_categories')->nullOnDelete();
            $table->decimal('price', 12, 2)->nullable()->default(null)->change();
            $table->integer('estimated_duration')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('service_types', function (Blueprint $table) {
            $table->dropForeign(['service_category_id']);
            $table->dropColumn('service_category_id');
            $table->decimal('price', 12, 2)->default(0)->change();
            $table->integer('estimated_duration')->default(0)->change();
        });
    }
};
