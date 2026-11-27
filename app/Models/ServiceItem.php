<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['service_id', 'item_id', 'item_name', 'quantity', 'unit_price', 'unit_cost'];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function getSubtotalAttribute(): int
    {
        return $this->quantity * $this->unit_price;
    }
}
