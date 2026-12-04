<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;
use Illuminate\\Database\\Eloquent\\SoftDeletes;

class AssetInventoryItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'inventory_id',
        'asset_id',
        'status',
        'discovered_asset_description',
        'notes',
        'checked_at',
    ];

    protected function casts(): array
    {
        return ['checked_at' => 'datetime'];
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(AssetInventory::class, 'inventory_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(AssetInspection::class, 'inventory_item_id');
    }
}
