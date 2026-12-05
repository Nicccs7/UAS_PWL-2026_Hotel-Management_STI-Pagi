<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'reservation_id',
    'payment_code',
    'amount',
    'payment_type',
    'payment_method',
    'proof_image',
    'status',
    'verified_by',
    'verified_at',
    'notes',
    'paid_at',
])]
class Payment extends Model
{
    public const TYPE_DP = 'dp';
    public const TYPE_FULL = 'full';
    public const TYPE_SETTLEMENT = 'settlement';

    public const METHOD_BANK_TRANSFER = 'bank_transfer';
    public const METHOD_CASH = 'cash';
    public const METHOD_QRIS = 'qris';

    public const STATUS_PENDING = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public static function generatePaymentCode(): string
    {
        do {
            $code = 'PAY-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4));
        } while (self::query()->where('payment_code', $code)->exists());

        return $code;
    }

    public function proofImageUrl(): ?string
    {
        if (! $this->proof_image) {
            return null;
        }

        return route('media.show', ['path' => $this->proof_image]);
    }
}
