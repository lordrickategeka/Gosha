<?php

namespace App\Domains\ServiceConfig\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id', 'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function vendor()
    {
        return $this->belongsTo(\App\Domains\Platform\Models\Vendor::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ServiceType::class, 'service_category_id');
    }
}
