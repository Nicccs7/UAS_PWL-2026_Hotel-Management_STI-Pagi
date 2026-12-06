<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $query = Room::query()->with('roomType');

        if ($request->filled('room_type_id')) {
            $query->where('room_type_id', (int) $request->input('room_type_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search): void {
                $q->where('room_number', 'like', "%{$search}%")
                    ->orWhere('floor', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        $rooms = $query->orderBy('floor')->orderBy('room_number')->paginate(15)->withQueryString();
        $roomTypes = RoomType::query()->orderBy('name')->get();

        return view('admin.rooms.index', compact('rooms', 'roomTypes'));
    }

    public function create(): View
    {
        $roomTypes = RoomType::query()->orderBy('name')->get();

        return view('admin.rooms.create', compact('roomTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'room_number' => ['required', 'string', 'max:20', 'unique:rooms,room_number'],
            'floor' => ['required', 'string', 'max:10'],
            'status' => ['required', Rule::in(Room::STATUSES)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        Room::create($validated);

        return redirect()
            ->route('admin.rooms.index')
            ->with('success', 'Unit kamar berhasil ditambahkan.');
    }

    public function edit(Room $room): View
    {
        $roomTypes = RoomType::query()->orderBy('name')->get();

        return view('admin.rooms.edit', compact('room', 'roomTypes'));
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'room_number' => ['required', 'string', 'max:20', Rule::unique('rooms', 'room_number')->ignore($room->id)],
            'floor' => ['required', 'string', 'max:10'],
            'status' => ['required', Rule::in(Room::STATUSES)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $room->update($validated);

        return redirect()
            ->route('admin.rooms.index')
            ->with('success', 'Data kamar berhasil diperbarui.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        if ($room->reservations()->exists()) {
            return back()->with('error', 'Kamar tidak dapat dihapus karena sudah memiliki riwayat reservasi.');
        }

        $room->delete();

        return redirect()
            ->route('admin.rooms.index')
            ->with('success', 'Unit kamar berhasil dihapus.');
    }
}
