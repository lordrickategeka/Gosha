<?php

use App\Domains\Platform\Models\PlatformSetting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        PlatformSetting::set(PlatformSetting::SUPPLIER_AUTO_APPROVAL, false, 'boolean', 'marketplace');
    }

    public function down(): void
    {
        PlatformSetting::where('key', PlatformSetting::SUPPLIER_AUTO_APPROVAL)->delete();
        PlatformSetting::clearCache();
    }
};
