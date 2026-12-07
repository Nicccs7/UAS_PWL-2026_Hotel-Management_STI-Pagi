<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomBoardController extends Controller
{
    public function index(Request $request): View
    {
        $query = Room::query()->with([
            'roomType',
            'reservations' => fn ($q) => $q
                ->where('status', Reservation::STATUS_CHECKED_IN)
                ->latest('actual_check_in_at')
                ->limit(1),
        ]);

        if ($request->filled('room_type_id')) {
            $query->where('room_type_id', (int) $request->input('room_type_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $rooms = $query->orderBy('floor')->orderBy('room_number')->get();
        $roomsByFloor = $rooms->groupBy('floor');
        $roomTypes = RoomType::query()->orderBy('name')->get();

        $summary = [
            'available' => Room::query()->where('status', Room::STATUS_AVAILABLE)->count(),
            'occupied' => Room::query()->where('status', Room::STATUS_OCCUPIED)->count(),
            'cleaning' => Room::query()->where('status', Room::STATUS_CLEANING)->count(),
            'maintenance' => Room::query()->where('status', Room::STATUS_MAINTENANCE)->count(),
        ];

        return view('receptionist.room-board.index', compact('roomsByFloor', 'roomTypes', 'summary'));
    }

    public function updateStatus(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Room::STATUSES)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $hasActiveGuest = $room->reservations()
            ->where('status', Reservation::STATUS_CHECKED_IN)
            ->exists();

        if ($hasActiveGuest && $validated['status'] !== Room::STATUS_OCCUPIED) {
            return back()->with('error', "Kamar {$room->room_number} sedang ditempati tamu aktif. Lakukan Check-Out pada reservasi terlebih dahulu.");
        }

        $room->status = $validated['status'];
        if ($request->has('notes')) {
            $room->notes = $validated['notes'];
        }
        $room->save();

        return back()->with('success', "Status kamar {$room->room_number} berhasil diperbarui.");
    }
}
