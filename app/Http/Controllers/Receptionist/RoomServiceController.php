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
            ->with(['reservation.room', 'service', 'requester', 'handler'])
            ->where('order_type', ServiceOrder::TYPE_ROOM_SERVICE);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('category')) {
            $category = (string) $request->input('category');
            $query->whereHas('service', function ($q) use ($category): void {
                $q->where('category', $category);
            });
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        $checkedInReservations = Reservation::query()
            ->with(['room', 'roomType'])
            ->where('status', Reservation::STATUS_CHECKED_IN)
            ->orderBy('room_id')
            ->get();

        $services = Service::query()
            ->where('is_active', true)
            ->where('available_as_room_service', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return view('receptionist.room-service.index', compact(
            'orders',
            'checkedInReservations',
            'services',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reservation_id' => ['required', 'integer', 'exists:reservations,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', Rule::in([ServiceOrder::STATUS_PENDING, ServiceOrder::STATUS_IN_PROGRESS, ServiceOrder::STATUS_COMPLETED])],
        ]);

        $reservation = Reservation::query()->findOrFail($validated['reservation_id']);

        if (! $reservation->canOrderRoomService()) {
            return back()->with('error', 'Pesanan Room Service hanya bisa ditambahkan pada reservasi yang berstatus Check-In.');
        }

        $service = Service::query()
            ->where('id', $validated['service_id'])
            ->where('is_active', true)
            ->where('available_as_room_service', true)
            ->firstOrFail();

        $status = $validated['status'] ?? ServiceOrder::STATUS_PENDING;
        $quantity = (int) $validated['quantity'];
        $unitPrice = (float) $service->price;
        $staff = $request->user();

        DB::transaction(function () use ($reservation, $service, $quantity, $unitPrice, $validated, $status, $staff): void {
            ServiceOrder::create([
                'reservation_id' => $reservation->id,
                'service_id' => $service->id,
                'order_type' => ServiceOrder::TYPE_ROOM_SERVICE,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => round($unitPrice * $quantity, 2),
                'notes' => $validated['notes'] ?? null,
                'status' => $status,
                'requested_by' => $staff->id,
                'handled_by' => $status !== ServiceOrder::STATUS_PENDING ? $staff->id : null,
                'completed_at' => $status === ServiceOrder::STATUS_COMPLETED ? now() : null,
            ]);

            if ($status === ServiceOrder::STATUS_COMPLETED) {
                $reservation->recalculateTotals();
            }
        });

        return back()->with('success', 'Pesanan Room Service berhasil ditambahkan.');
    }

    public function updateStatus(Request $request, ServiceOrder $serviceOrder): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(ServiceOrder::STATUSES)],
        ]);

        if ($serviceOrder->reservation->status === Reservation::STATUS_CHECKED_OUT) {
            return back()->with('error', 'Tidak dapat mengubah pesanan layanan pada reservasi yang sudah Check-Out.');
        }

        $newStatus = $validated['status'];

        DB::transaction(function () use ($request, $serviceOrder, $newStatus): void {
            $serviceOrder->update([
                'status' => $newStatus,
                'handled_by' => $request->user()->id,
                'completed_at' => $newStatus === ServiceOrder::STATUS_COMPLETED ? now() : null,
            ]);

            $serviceOrder->reservation->recalculateTotals();
        });

        return back()->with('success', 'Status pesanan layanan berhasil diperbarui.');
    }
}
