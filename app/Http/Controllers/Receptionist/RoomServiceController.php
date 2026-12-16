<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\ServiceOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomServiceController extends Controller
{
    public function index(Request $request): View
    {
        $query = ServiceOrder::query()
            ->with(['reservation.room', 'reservation.roomType', 'service', 'handler'])
            ->where('order_type', ServiceOrder::TYPE_ROOM_SERVICE);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search): void {
                $q->whereHas('service', fn ($s) => $s->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('reservation', function ($r) use ($search): void {
                        $r->where('booking_code', 'like', "%{$search}%")
                            ->orWhere('customer_name', 'like', "%{$search}%")
                            ->orWhereHas('room', fn ($rm) => $rm->where('room_number', 'like', "%{$search}%"));
                    });
            });
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        $activeReservations = Reservation::query()
            ->with('room')
            ->where('status', Reservation::STATUS_CHECKED_IN)
            ->orderBy('room_id')
            ->get();

        $availableServices = Service::query()
            ->where('is_active', true)
            ->where('available_as_room_service', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return view('receptionist.room-services.index', compact(
            'orders',
            'activeReservations',
            'availableServices',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reservation_id' => ['required', 'integer', 'exists:reservations,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $reservation = Reservation::query()->findOrFail($validated['reservation_id']);
        if (! $reservation->canOrderRoomService()) {
            return back()->with('error', 'Room service hanya dapat dipesan untuk tamu yang berstatus Check-In.');
        }

        $service = Service::query()
            ->where('is_active', true)
            ->where('available_as_room_service', true)
            ->findOrFail($validated['service_id']);

        $subtotal = round((float) $service->price * (int) $validated['quantity'], 2);

        ServiceOrder::create([
            'reservation_id' => $reservation->id,
            'service_id' => $service->id,
            'order_type' => ServiceOrder::TYPE_ROOM_SERVICE,
            'quantity' => (int) $validated['quantity'],
            'unit_price' => $service->price,
            'subtotal' => $subtotal,
            'notes' => $validated['notes'] ?? null,
            'status' => ServiceOrder::STATUS_PENDING,
            'requested_by' => $request->user()->id,
        ]);

        return back()->with('success', "Pesanan {$service->name} untuk kamar {$reservation->room?->room_number} berhasil dicatat.");
    }

    public function updateStatus(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        $serviceOrder->load('reservation');

        if (
            $serviceOrder->reservation
            && in_array($serviceOrder->reservation->status, [Reservation::STATUS_CHECKED_OUT, Reservation::STATUS_CANCELLED], true)
        ) {
            return back()->with('error', 'Status pesanan tidak dapat diubah karena reservasi sudah selesai (Check-Out) atau dibatalkan.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(ServiceOrder::STATUSES)],
        ]);

        DB::transaction(function () use ($request, $serviceOrder, $validated): void {
            $serviceOrder->status = $validated['status'];
            $serviceOrder->handled_by = $request->user()->id;
            $serviceOrder->completed_at = $validated['status'] === ServiceOrder::STATUS_COMPLETED ? now() : null;
            $serviceOrder->save();

            $serviceOrder->reservation?->recalculateTotals();
        });

        return back()->with('success', 'Status pesanan room service berhasil diperbarui.');
    }
}
