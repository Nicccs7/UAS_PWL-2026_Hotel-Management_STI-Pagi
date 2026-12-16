<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\RoomType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class HomeController extends Controller
{
    public function index(): View
    {
        $featuredRoomTypes = collect();
        $facilities = collect();

        try {
            if (Schema::hasTable('room_types')) {
                $featuredRoomTypes = RoomType::query()
                    ->with('facilities')
                    ->where('is_active', true)
                    ->orderBy('base_price')
                    ->limit(6)
                    ->get();
            }

            if (Schema::hasTable('facilities')) {
                $facilities = Facility::query()
                    ->orderBy('name')
                    ->get();
            }
        } catch (Throwable) {
            $featuredRoomTypes = new Collection();
            $facilities = new Collection();
        }

        return view('home', compact('featuredRoomTypes', 'facilities'));
    }

    public function rooms(Request $request): View
    {
        $validated = $request->validate([
            'check_in_date' => ['nullable', 'date', 'after_or_equal:today'],
            'check_out_date' => ['nullable', 'date', 'after:check_in_date'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:20'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'facility_id' => ['nullable', 'integer', 'exists:facilities,id'],
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:price_asc,price_desc,capacity_desc'],
        ]);

        $checkIn = ! empty($validated['check_in_date'])
            ? Carbon::parse($validated['check_in_date'])
            : Carbon::today();
        $checkOut = ! empty($validated['check_out_date'])
            ? Carbon::parse($validated['check_out_date'])
            : $checkIn->copy()->addDay();

        if ($checkOut->lte($checkIn)) {
            $checkOut = $checkIn->copy()->addDay();
        }

        $totalNights = max(1, (int) $checkIn->diffInDays($checkOut));
        $roomTypes = new Collection();
        $facilities = new Collection();

        try {
            if (Schema::hasTable('room_types')) {
                $query = RoomType::query()
                    ->with('facilities')
                    ->where('is_active', true);

                if (! empty($validated['search'])) {
                    $search = trim($validated['search']);
                    $query->where(function ($q) use ($search): void {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
                }

                if (! empty($validated['guests'])) {
                    $query->where('capacity', '>=', (int) $validated['guests']);
                }

                if (! empty($validated['max_price'])) {
                    $query->where('base_price', '<=', (float) $validated['max_price']);
                }

                if (! empty($validated['facility_id'])) {
                    $facilityId = (int) $validated['facility_id'];
                    $query->whereHas('facilities', function ($q) use ($facilityId): void {
                        $q->where('facilities.id', $facilityId);
                    });
                }

                match ($validated['sort'] ?? 'price_asc') {
                    'price_desc' => $query->orderByDesc('base_price'),
                    'capacity_desc' => $query->orderByDesc('capacity')->orderBy('base_price'),
                    default => $query->orderBy('base_price'),
                };

                $roomTypes = $query->get()->map(function (RoomType $roomType) use ($checkIn, $checkOut): RoomType {
                    $roomType->setAttribute(
                        'available_rooms_count',
                        $roomType->availableRoomsCount($checkIn, $checkOut)
                    );

                    return $roomType;
                });
            }

            if (Schema::hasTable('facilities')) {
                $facilities = Facility::query()->orderBy('name')->get();
            }
        } catch (Throwable) {
            $roomTypes = new Collection();
            $facilities = new Collection();
        }

        return view('rooms', [
            'roomTypes' => $roomTypes,
            'facilities' => $facilities,
            'checkInDate' => $checkIn->toDateString(),
            'checkOutDate' => $checkOut->toDateString(),
            'totalNights' => $totalNights,
            'guests' => (int) ($validated['guests'] ?? 2),
            'filters' => $validated,
        ]);
    }

    public function showRoom(Request $request, string $slug): View
    {
        $roomType = RoomType::query()
            ->with('facilities')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $checkIn = $request->filled('check_in_date')
            ? Carbon::parse((string) $request->input('check_in_date'))
            : Carbon::today();
        if ($checkIn->lt(Carbon::today())) {
            $checkIn = Carbon::today();
        }

        $checkOut = $request->filled('check_out_date')
            ? Carbon::parse((string) $request->input('check_out_date'))
            : $checkIn->copy()->addDay();
        if ($checkOut->lte($checkIn)) {
            $checkOut = $checkIn->copy()->addDay();
        }

        $guests = max(1, min((int) $request->input('guests', 2), $roomType->capacity));
        $totalNights = max(1, (int) $checkIn->diffInDays($checkOut));
        $availableCount = $roomType->availableRoomsCount($checkIn, $checkOut);
        $estimatedSubtotal = round((float) $roomType->base_price * $totalNights, 2);

        $otherRoomTypes = RoomType::query()
            ->with('facilities')
            ->where('is_active', true)
            ->where('id', '!=', $roomType->id)
            ->orderBy('base_price')
            ->limit(3)
            ->get();

        return view('room-detail', [
            'roomType' => $roomType,
            'checkInDate' => $checkIn->toDateString(),
            'checkOutDate' => $checkOut->toDateString(),
            'guests' => $guests,
            'totalNights' => $totalNights,
            'availableCount' => $availableCount,
            'estimatedSubtotal' => $estimatedSubtotal,
            'otherRoomTypes' => $otherRoomTypes,
        ]);
    }
}
