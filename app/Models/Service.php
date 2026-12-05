<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'category',
    'description',
    'price',
    'unit',
    'available_at_booking',
    'available_as_room_service',
    'is_active',
])]
class Service extends Model
{
    public const CATEGORY_FOOD_BEVERAGE = 'food_beverage';
    public const CATEGORY_LAUNDRY = 'laundry';
    public const CATEGORY_HOUSEKEEPING = 'housekeeping';
    public const CATEGORY_EXTRA_AMENITY = 'extra_amenity';

    public const CATEGORIES = [
        self::CATEGORY_FOOD_BEVERAGE,
        self::CATEGORY_LAUNDRY,
        self::CATEGORY_HOUSEKEEPING,
        self::CATEGORY_EXTRA_AMENITY,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'available_at_booking' => 'boolean',
            'available_as_room_service' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function serviceOrders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class);
    }
}
