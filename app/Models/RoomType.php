<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'base_price', 'capacity', 'image', 'is_active'])]
class RoomType extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'room_type_facility');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * Count available rooms for this type within a check-in/check-out date range.
     */
    public function availableRoomsCount(
        CarbonInterface $checkIn,
        CarbonInterface $checkOut,
        ?int $ignoreReservationId = null,
    ): int {
        $totalOperationalRooms = $this->rooms()
            ->where('status', '!=', Room::STATUS_MAINTENANCE)
            ->count();

        if ($totalOperationalRooms === 0) {
            return 0;
        }

        $overlappingQuery = Reservation::query()
            ->where('room_type_id', $this->id)
            ->whereIn('status', Reservation::ACTIVE_STATUSES)
            ->where('check_in_date', '<', $checkOut->toDateString())
            ->where('check_out_date', '>', $checkIn->toDateString());

        if ($ignoreReservationId !== null) {
            $overlappingQuery->where('id', '!=', $ignoreReservationId);
        }

        return max(0, $totalOperationalRooms - $overlappingQuery->count());
    }

    public function imageUrl(): ?string
    {
        if (! $this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://') || str_starts_with($this->image, '/')) {
            return $this->image;
        }

        return route('media.show', ['path' => $this->image]);
    }
}
