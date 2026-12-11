<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    /** Alur: menunggu -> dikerjakan -> selesai. Dibatalkan bisa dari status mana pun (oleh pemilik). */
    public const STATUSES = ['waiting' => 'Menunggu', 'working' => 'Dikerjakan', 'done' => 'Selesai', 'canceled' => 'Dibatalkan'];

    public const FORWARD = ['waiting' => ['working', 'done'], 'working' => ['done']];

    public const TOTAL_SQL = '(services.labor_fee + COALESCE((SELECT SUM(service_items.quantity * service_items.unit_price) FROM service_items WHERE service_items.service_id = services.id), 0))';

    public const PAID_SQL = '(SELECT COALESCE(SUM(service_payments.amount), 0) FROM service_payments WHERE service_payments.service_id = services.id)';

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

    public function payments(): HasMany
    {
        return $this->hasMany(ServicePayment::class)->orderBy('paid_at')->orderBy('id');
    }

    /** Servis yang belum dibatalkan dan tagihannya belum lunas. */
    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->where('services.status', '!=', 'canceled')->whereRaw(self::TOTAL_SQL.' > '.self::PAID_SQL);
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

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** @return array<int, string> status berikutnya yang boleh dipilih */
    public function getNextStatusesAttribute(): array
    {
        return self::FORWARD[$this->status] ?? [];
    }

    public function getPaidTotalAttribute(): int
    {
        return (int) $this->payments->sum('amount');
    }

    public function getBalanceAttribute(): int
    {
        return max(0, $this->total - $this->paid_total);
    }

    /** paid | partial | unpaid (servis dibatalkan: null) */
    public function getPaymentStateAttribute(): ?string
    {
        if ($this->is_canceled) {
            return null;
        }

        if ($this->balance === 0) {
            return 'paid';
        }

        return $this->paid_total > 0 ? 'partial' : 'unpaid';
    }
}
