<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('service_catalogue_groups')) {
            Schema::create('service_catalogue_groups', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('service_catalogue_activities')) {
            Schema::create('service_catalogue_activities', function (Blueprint $table) {
                $table->id();
                $table->foreignId('service_catalogue_group_id')->constrained('service_catalogue_groups')->cascadeOnDelete();
                $table->string('name');
                $table->text('description')->nullable();
                $table->text('common_linked_parts')->nullable();
                $table->decimal('default_price', 12, 2)->nullable();
                $table->unsignedInteger('estimated_duration')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['service_catalogue_group_id', 'name'], 'scg_activity_name_unique');
            });
        }

        if (! Schema::hasColumn('service_categories', 'vendor_id')) {
            Schema::table('service_categories', function (Blueprint $table) {
                $table->dropUnique('service_categories_name_unique');
                $table->foreignId('vendor_id')->nullable()->after('id')->constrained('vendors')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('service_types', 'vendor_id')) {
            Schema::table('service_types', function (Blueprint $table) {
                $table->foreignId('vendor_id')->nullable()->after('id')->constrained('vendors')->nullOnDelete();
                $table->foreignId('service_catalogue_activity_id')->nullable()->after('service_category_id')->constrained('service_catalogue_activities')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('service_types', function (Blueprint $table) {
            if (Schema::hasColumn('service_types', 'service_catalogue_activity_id')) {
                $table->dropForeign(['service_catalogue_activity_id']);
                $table->dropColumn('service_catalogue_activity_id');
            }
            if (Schema::hasColumn('service_types', 'vendor_id')) {
                $table->dropForeign(['vendor_id']);
                $table->dropColumn('vendor_id');
            }
        });
        Schema::table('service_categories', function (Blueprint $table) {
            if (Schema::hasColumn('service_categories', 'vendor_id')) {
                $table->dropForeign(['vendor_id']);
                $table->dropColumn('vendor_id');
            }
        });
        Schema::dropIfExists('service_catalogue_activities');
        Schema::dropIfExists('service_catalogue_groups');
    }
};
