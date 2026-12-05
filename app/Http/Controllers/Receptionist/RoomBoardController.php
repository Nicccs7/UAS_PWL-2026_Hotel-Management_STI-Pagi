<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomBoardController extends Controller
{
    public function index(): View
    {
        $roomsByFloor = Room::query()
            ->with([
                'roomType',
                'reservations' => fn ($q) => $q->where('status', Reservation::STATUS_CHECKED_IN)->latest(),
            ])
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get()
            ->groupBy('floor');

        $summary = [
            'available' => Room::query()->where('status', Room::STATUS_AVAILABLE)->count(),
            'occupied' => Room::query()->where('status', Room::STATUS_OCCUPIED)->count(),
            'cleaning' => Room::query()->where('status', Room::STATUS_CLEANING)->count(),
            'maintenance' => Room::query()->where('status', Room::STATUS_MAINTENANCE)->count(),
        ];

        return view('receptionist.rooms.index', compact('roomsByFloor', 'summary'));
    }

    public function markAvailable(Room $room): RedirectResponse
    {
        if ($room->status === Room::STATUS_OCCUPIED) {
            return back()->with('error', 'Kamar yang sedang terisi tamu tidak dapat langsung diubah ke Tersedia.');
        }

        $room->update(['status' => Room::STATUS_AVAILABLE]);

        return back()->with('success', "Kamar {$room->room_number} kini berstatus Tersedia.");
    }

    public function updateStatus(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([Room::STATUS_AVAILABLE, Room::STATUS_CLEANING, Room::STATUS_MAINTENANCE])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($room->status === Room::STATUS_OCCUPIED) {
            return back()->with('error', 'Kamar sedang terisi. Lakukan Check-Out terlebih dahulu.');
        }

        $room->update([
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? $room->notes,
        ]);

        return back()->with('success', "Status Kamar {$room->room_number} berhasil diperbarui.");
    }
}
