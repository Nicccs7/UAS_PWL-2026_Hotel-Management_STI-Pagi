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
            ->with(['room', 'roomType'])
            ->where('user_id', $user->id)
            ->where('status', Reservation::STATUS_CHECKED_IN)
            ->latest('actual_check_in_at')
            ->get();

        $availableServices = Service::query()
            ->where('is_active', true)
            ->where('available_as_room_service', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $servicesByCategory = $availableServices->groupBy('category');

        $ordersQuery = ServiceOrder::query()
            ->with(['reservation.room', 'service'])
            ->where('order_type', ServiceOrder::TYPE_ROOM_SERVICE)
            ->whereHas('reservation', fn ($q) => $q->where('user_id', $user->id));

        if ($request->filled('status')) {
            $ordersQuery->where('status', (string) $request->input('status'));
        }

        $orders = $ordersQuery->latest()->paginate(10)->withQueryString();

        return view('customer.room-services.index', compact(
            'activeReservations',
            'availableServices',
            'servicesByCategory',
            'orders',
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

        $user = $request->user();

        $reservation = Reservation::query()
            ->where('id', $validated['reservation_id'])
            ->where('user_id', $user->id)
            ->firstOrFail();

        if (! $reservation->canOrderRoomService()) {
            return back()
                ->withInput()
                ->with('error', 'Room service hanya dapat dipesan saat status reservasi Anda sedang Check-In.');
        }

        $service = Service::query()
            ->where('id', $validated['service_id'])
            ->where('is_active', true)
            ->where('available_as_room_service', true)
            ->first();

        if (! $service) {
            return back()
                ->withInput()
                ->withErrors(['service_id' => 'Layanan yang dipilih saat ini tidak tersedia untuk room service.']);
        }

        $quantity = (int) $validated['quantity'];
        $subtotal = round((float) $service->price * $quantity, 2);

        ServiceOrder::create([
            'reservation_id' => $reservation->id,
            'service_id' => $service->id,
            'order_type' => ServiceOrder::TYPE_ROOM_SERVICE,
            'quantity' => $quantity,
            'unit_price' => $service->price,
            'subtotal' => $subtotal,
            'notes' => $validated['notes'] ?? null,
            'status' => ServiceOrder::STATUS_PENDING,
            'requested_by' => $user->id,
        ]);

        return redirect()
            ->route('customer.room-services.index')
            ->with('success', "Pesanan {$service->name} (×{$quantity}) berhasil dikirim ke Front Office.");
    }

    public function cancel(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        $serviceOrder->load('reservation');

        if (
            $serviceOrder->order_type !== ServiceOrder::TYPE_ROOM_SERVICE
            || $serviceOrder->reservation?->user_id !== $request->user()->id
        ) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah pesanan ini.');
        }

        if ($serviceOrder->status !== ServiceOrder::STATUS_PENDING) {
            return back()->with('error', 'Pesanan yang sudah diproses atau selesai tidak dapat dibatalkan.');
        }

        $serviceOrder->status = ServiceOrder::STATUS_CANCELLED;
        $serviceOrder->save();

        return back()->with('success', 'Pesanan room service berhasil dibatalkan.');
    }
}
