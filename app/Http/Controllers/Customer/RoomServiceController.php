<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\ServiceOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomServiceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $activeReservations = Reservation::query()
            ->with(['roomType', 'room'])
            ->where('user_id', $user->id)
            ->where('status', Reservation::STATUS_CHECKED_IN)
            ->latest()
            ->get();

        $services = Service::query()
            ->where('is_active', true)
            ->where('available_as_room_service', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->groupBy('category');

        $myOrders = ServiceOrder::query()
            ->with(['service', 'reservation.room'])
            ->where('order_type', ServiceOrder::TYPE_ROOM_SERVICE)
            ->whereHas('reservation', function ($q) use ($user): void {
                $q->where('user_id', $user->id);
            })
            ->latest()
            ->paginate(10);

        return view('customer.room-service.index', compact('activeReservations', 'services', 'myOrders'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reservation_id' => ['required', 'integer', 'exists:reservations,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $reservation = Reservation::query()
            ->where('id', $validated['reservation_id'])
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if (! $reservation->canOrderRoomService()) {
            return back()->with('error', 'Room Service hanya dapat dipesan saat status reservasi Anda Check-In.');
        }

        $service = Service::query()
            ->where('id', $validated['service_id'])
            ->where('is_active', true)
            ->where('available_as_room_service', true)
            ->firstOrFail();

        $quantity = (int) $validated['quantity'];
        $unitPrice = (float) $service->price;

        ServiceOrder::create([
            'reservation_id' => $reservation->id,
            'service_id' => $service->id,
            'order_type' => ServiceOrder::TYPE_ROOM_SERVICE,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'subtotal' => round($unitPrice * $quantity, 2),
            'notes' => $validated['notes'] ?? null,
            'status' => ServiceOrder::STATUS_PENDING,
            'requested_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Pesanan Room Service berhasil dikirim dan sedang menunggu diproses.');
    }
}
