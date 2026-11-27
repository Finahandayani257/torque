<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = ['number', 'customer_name', 'customer_phone', 'vehicle', 'plate', 'complaint', 'labor_fee', 'status', 'user_id'];

    protected function casts(): array
    {
        return ['labor_fee' => 'integer'];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ServiceItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function getPartsTotalAttribute(): int
    {
        return (int) $this->lines->sum(fn ($l) => $l->quantity * $l->unit_price);
    }

    public function getTotalAttribute(): int
    {
        return $this->parts_total + $this->labor_fee;
    }

    public function getIsCanceledAttribute(): bool
    {
        return $this->status === 'canceled';
    }
}
