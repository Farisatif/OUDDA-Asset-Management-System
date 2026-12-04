<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\HasOne;
use Illuminate\\Database\\Eloquent\\Relations\\MorphMany;
use Illuminate\\Database\\Eloquent\\SoftDeletes;

class BorrowingRequest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'asset_id',
        'user_id',
        'approved_by',
        'request_date',
        'start_date',
        'due_date',
        'purpose',
        'status',
        'decision_at',
        'rejection_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'request_date' => 'datetime',
            'start_date' => 'datetime',
            'due_date' => 'datetime',
            'decision_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function borrowingRecord(): HasOne
    {
        return $this->hasOne(BorrowingRecord::class, 'request_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
