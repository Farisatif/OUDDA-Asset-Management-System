<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\MorphMany;
use Illuminate\\Database\\Eloquent\\SoftDeletes;

class AssetInspection extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'asset_id',
        'inspected_by',
        'borrowing_record_id',
        'inventory_item_id',
        'inspection_type',
        'condition_status',
        'notes',
        'inspected_at',
    ];

    protected function casts(): array
    {
        return ['inspected_at' => 'datetime'];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(AssetInventoryItem::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
