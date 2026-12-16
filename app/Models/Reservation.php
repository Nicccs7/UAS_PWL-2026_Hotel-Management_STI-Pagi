<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'booking_code',
    'user_id',
    'room_type_id',
    'room_id',
    'voucher_id',
    'customer_name',
    'customer_email',
    'customer_phone',
    'customer_id_number',
    'check_in_date',
    'check_out_date',
    'actual_check_in_at',
    'actual_check_out_at',
    'total_nights',
    'total_guests',
    'room_price_per_night',
    'room_subtotal',
    'service_subtotal',
    'discount_amount',
    'grand_total',
    'status',
    'payment_status',
    'special_requests',
    'created_by',
])]
class Reservation extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_WAITING_VERIFICATION = 'waiting_verification';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CHECKED_IN = 'checked_in';
    public const STATUS_CHECKED_OUT = 'checked_out';
    public const STATUS_CANCELLED = 'cancelled';

    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_WAITING_VERIFICATION,
        self::STATUS_CONFIRMED,
        self::STATUS_CHECKED_IN,
    ];

    public const PAYMENT_UNPAID = 'unpaid';
    public const PAYMENT_PARTIAL = 'partial';
    public const PAYMENT_PAID = 'paid';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'actual_check_in_at' => 'datetime',
            'actual_check_out_at' => 'datetime',
            'total_nights' => 'integer',
            'total_guests' => 'integer',
            'room_price_per_night' => 'decimal:2',
            'room_subtotal' => 'decimal:2',
            'service_subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function serviceOrders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public static function generateBookingCode(): string
    {
        do {
            $code = 'HTL-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
        } while (self::query()->where('booking_code', $code)->exists());

        return $code;
    }

    public function verifiedPaidAmount(): float
    {
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments
                ->where('status', Payment::STATUS_VERIFIED)
                ->sum('amount');
        }

        return (float) $this->payments()
            ->where('status', Payment::STATUS_VERIFIED)
            ->sum('amount');
    }

    public function remainingBalance(): float
    {
        return max(0.0, round((float) $this->grand_total - $this->verifiedPaidAmount(), 2));
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_WAITING_VERIFICATION,
            self::STATUS_CONFIRMED,
        ], true);
    }

    public function canOrderRoomService(): bool
    {
        return $this->status === self::STATUS_CHECKED_IN;
    }

    /**
     * Get physical rooms available to assign to this reservation at check-in.
     *
     * @return Collection<int, Room>
     */
    public function assignableRooms(): Collection
    {
        $busyRoomIds = self::query()
            ->where('room_type_id', $this->room_type_id)
            ->where('id', '!=', $this->id)
            ->whereNotNull('room_id')
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->where('check_in_date', '<', $this->check_out_date->toDateString())
            ->where('check_out_date', '>', $this->check_in_date->toDateString())
            ->pluck('room_id');

        return Room::query()
            ->where('room_type_id', $this->room_type_id)
            ->where('status', Room::STATUS_AVAILABLE)
            ->whereNotIn('id', $busyRoomIds)
            ->orderBy('room_number')
            ->get();
    }

    /**
     * Recalculate service subtotal, grand total, and payment status from related records.
     */
    public function recalculateTotals(): self
    {
        $bookingAddonTotal = (float) $this->serviceOrders()
            ->where('order_type', ServiceOrder::TYPE_BOOKING_ADDON)
            ->where('status', '!=', ServiceOrder::STATUS_CANCELLED)
            ->sum('subtotal');

        $roomServiceTotal = (float) $this->serviceOrders()
            ->where('order_type', ServiceOrder::TYPE_ROOM_SERVICE)
            ->where('status', ServiceOrder::STATUS_COMPLETED)
            ->sum('subtotal');

        $serviceSubtotal = round($bookingAddonTotal + $roomServiceTotal, 2);
        $grandTotal = max(0.0, round((float) $this->room_subtotal + $serviceSubtotal - (float) $this->discount_amount, 2));

        $verifiedPaid = (float) $this->payments()
            ->where('status', Payment::STATUS_VERIFIED)
            ->sum('amount');

        $paymentStatus = match (true) {
            $grandTotal <= 0.0 => self::PAYMENT_PAID,
            $verifiedPaid <= 0.0 => self::PAYMENT_UNPAID,
            $verifiedPaid + 0.01 >= $grandTotal => self::PAYMENT_PAID,
            default => self::PAYMENT_PARTIAL,
        };

        $this->service_subtotal = $serviceSubtotal;
        $this->grand_total = $grandTotal;
        $this->payment_status = $paymentStatus;

        if (
            ($verifiedPaid > 0.0 || $grandTotal <= 0.0)
            && in_array($this->status, [self::STATUS_PENDING, self::STATUS_WAITING_VERIFICATION], true)
        ) {
            $this->status = self::STATUS_CONFIRMED;
        }

        $this->save();

        return $this->refresh();
    }
}
