<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'name',
    'discount_type',
    'discount_value',
    'min_transaction',
    'max_discount',
    'quota',
    'used_count',
    'valid_from',
    'valid_until',
    'is_active',
])]
class Voucher extends Model
{
    public const TYPE_PERCENTAGE = 'percentage';
    public const TYPE_FIXED = 'fixed';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'min_transaction' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'quota' => 'integer',
            'used_count' => 'integer',
            'valid_from' => 'date',
            'valid_until' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * Validate voucher against subtotal and date; returns error message or null if valid.
     */
    public function validationError(float $subtotal, ?CarbonInterface $date = null): ?string
    {
        $checkDate = ($date ?? now())->toDateString();

        if (! $this->is_active) {
            return 'Voucher sudah tidak aktif.';
        }

        if ($checkDate < $this->valid_from->toDateString() || $checkDate > $this->valid_until->toDateString()) {
            return 'Voucher berada di luar masa berlaku.';
        }

        if ($this->quota !== null && $this->used_count >= $this->quota) {
            return 'Kuota pemakaian voucher sudah habis.';
        }

        if ($subtotal < (float) $this->min_transaction) {
            $minFormatted = 'Rp '.number_format((float) $this->min_transaction, 0, ',', '.');

            return "Minimal transaksi untuk voucher ini adalah {$minFormatted}.";
        }

        return null;
    }

    public function calculateDiscount(float $subtotal): float
    {
        if ($this->discount_type === self::TYPE_PERCENTAGE) {
            $discount = round($subtotal * ((float) $this->discount_value / 100), 2);

            if ($this->max_discount !== null) {
                $discount = min($discount, (float) $this->max_discount);
            }

            return min($discount, $subtotal);
        }

        return min((float) $this->discount_value, $subtotal);
    }
}
