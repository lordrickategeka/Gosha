<?php

namespace App\Domains\ServiceConfig\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceCatalogueActivity extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_catalogue_group_id', 'name', 'description', 'common_linked_parts',
        'default_price', 'estimated_duration', 'is_active',
    ];

    protected $casts = [
        'default_price' => 'decimal:2',
        'estimated_duration' => 'integer',
        'is_active' => 'boolean',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(ServiceCatalogueGroup::class, 'service_catalogue_group_id');
    }
}
