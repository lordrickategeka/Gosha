<?php
namespace App\Domains\ServiceConfig\Models;

use App\Domains\Commissions\Models\CommissionPriceList;
use App\Domains\Operations\Models\JobCard;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceType extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id', 'service_category_id', 'service_catalogue_activity_id', 'name', 'description', 'price', 'estimated_duration', 'is_active'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'estimated_duration' => 'integer',
        'is_active' => 'boolean',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function vendor()
    {
        return $this->belongsTo(\App\Domains\Platform\Models\Vendor::class);
    }

    public function catalogueActivity(): BelongsTo
    {
        return $this->belongsTo(ServiceCatalogueActivity::class, 'service_catalogue_activity_id');
    }

    public function jobCards()
    {
        return $this->hasMany(JobCard::class);
    }

    public function commissionPriceLists()
    {
        return $this->hasMany(CommissionPriceList::class);
    }
}
