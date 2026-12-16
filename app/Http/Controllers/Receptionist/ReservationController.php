<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function index(Request $request): View
    {
        $query = Reservation::query()->with(['roomType', 'room', 'payments']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search): void {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', (string) $request->input('payment_status'));
        }

        if ($request->filled('date')) {
            $date = (string) $request->input('date');
            $query->where(function ($q) use ($date): void {
                $q->whereDate('check_in_date', $date)
                    ->orWhereDate('check_out_date', $date);
            });
        }

        $reservations = $query->latest()->paginate(15)->withQueryString();

        return view('receptionist.reservations.index', compact('reservations'));
    }

    public function create(): View
    {
        $roomTypes = RoomType::query()
            ->where('is_active', true)
            ->orderBy('base_price')
            ->get();

        $addonServices = Service::query()
            ->where('is_active', true)
            ->where('available_at_booking', true)
            ->orderBy('name')
            ->get();

        return view('receptionist.reservations.create', compact('roomTypes', 'addonServices'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_id_number' => ['nullable', 'string', 'max:50'],
            'check_in_date' => ['required', 'date', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'total_guests' => ['required', 'integer', 'min:1', 'max:20'],
            'voucher_code' => ['nullable', 'string', 'max:40'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
            'addon_quantities' => ['nullable', 'array'],
            'addon_quantities.*' => ['nullable', 'integer', 'min:0', 'max:50'],
            'initial_payment_amount' => ['nullable', 'numeric', 'min:0'],
            'initial_payment_method' => ['nullable', Rule::in([Payment::METHOD_CASH, Payment::METHOD_QRIS, Payment::METHOD_BANK_TRANSFER])],
        ]);

        $checkIn = Carbon::parse($validated['check_in_date']);
        $checkOut = Carbon::parse($validated['check_out_date']);
        $totalNights = max(1, (int) $checkIn->diffInDays($checkOut));

        // Prepare add-on services
        $selectedAddons = [];
        $serviceSubtotal = 0.0;
        $addonQuantities = $validated['addon_quantities'] ?? [];

        if (! empty($addonQuantities)) {
            $servicesById = Service::query()
                ->where('is_active', true)
                ->where('available_at_booking', true)
                ->whereIn('id', array_keys($addonQuantities))
                ->get()
                ->keyBy('id');

            foreach ($addonQuantities as $serviceId => $qty) {
                $quantity = (int) $qty;
                if ($quantity <= 0 || ! isset($servicesById[$serviceId])) {
                    continue;
                }

                $service = $servicesById[$serviceId];
                $lineSubtotal = round((float) $service->price * $quantity, 2);
                $serviceSubtotal += $lineSubtotal;

                $selectedAddons[] = [
                    'service' => $service,
                    'quantity' => $quantity,
                    'subtotal' => $lineSubtotal,
                ];
            }
        }

        $initialPayment = round((float) ($validated['initial_payment_amount'] ?? 0), 2);

        $reservation = DB::transaction(function () use (
            $request,
            $validated,
            $checkIn,
            $checkOut,
            $totalNights,
            $serviceSubtotal,
            $selectedAddons,
            $initialPayment,
        ): Reservation {
            $roomType = RoomType::query()
                ->where('is_active', true)
                ->lockForUpdate()
                ->find($validated['room_type_id']);

            if (! $roomType) {
                throw ValidationException::withMessages([
                    'room_type_id' => 'Tipe kamar yang dipilih sedang tidak aktif atau tidak ditemukan.',
                ]);
            }

            if ((int) $validated['total_guests'] > $roomType->capacity) {
                throw ValidationException::withMessages([
                    'total_guests' => "Kapasitas maksimal untuk {$roomType->name} adalah {$roomType->capacity} tamu.",
                ]);
            }

            if ($roomType->availableRoomsCount($checkIn, $checkOut) <= 0) {
                throw ValidationException::withMessages([
                    'room_type_id' => "Tidak ada kamar {$roomType->name} yang tersedia pada tanggal tersebut.",
                ]);
            }

            $roomSubtotal = round((float) $roomType->base_price * $totalNights, 2);

            // Validate optional voucher under lock
            $voucher = null;
            $discountAmount = 0.0;
            if (! empty($validated['voucher_code'])) {
                $code = strtoupper(trim($validated['voucher_code']));
                $voucher = Voucher::query()
                    ->where('code', $code)
                    ->lockForUpdate()
                    ->first();

                if (! $voucher) {
                    throw ValidationException::withMessages([
                        'voucher_code' => 'Kode voucher tidak ditemukan.',
                    ]);
                }

                $voucherError = $voucher->validationError($roomSubtotal + $serviceSubtotal);
                if ($voucherError !== null) {
                    throw ValidationException::withMessages([
                        'voucher_code' => $voucherError,
                    ]);
                }

                $discountAmount = $voucher->calculateDiscount($roomSubtotal + $serviceSubtotal);
            }

            $grandTotal = max(0.0, round($roomSubtotal + $serviceSubtotal - $discountAmount, 2));

            if ($initialPayment > $grandTotal && $grandTotal > 0) {
                throw ValidationException::withMessages([
                    'initial_payment_amount' => 'Nominal pembayaran awal melebihi total tagihan (Rp '.number_format($grandTotal, 0, ',', '.').').',
                ]);
            }

            $reservation = Reservation::create([
                'booking_code' => Reservation::generateBookingCode(),
                'room_type_id' => $roomType->id,
                'voucher_id' => $voucher?->id,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'] ?? null,
                'customer_phone' => $validated['customer_phone'],
                'customer_id_number' => $validated['customer_id_number'] ?? null,
                'check_in_date' => $checkIn->toDateString(),
                'check_out_date' => $checkOut->toDateString(),
                'total_nights' => $totalNights,
                'total_guests' => (int) $validated['total_guests'],
                'room_price_per_night' => $roomType->base_price,
                'room_subtotal' => $roomSubtotal,
                'service_subtotal' => $serviceSubtotal,
                'discount_amount' => $discountAmount,
                'grand_total' => $grandTotal,
                'status' => Reservation::STATUS_PENDING,
                'payment_status' => Reservation::PAYMENT_UNPAID,
                'special_requests' => $validated['special_requests'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            foreach ($selectedAddons as $addon) {
                ServiceOrder::create([
                    'reservation_id' => $reservation->id,
                    'service_id' => $addon['service']->id,
                    'order_type' => ServiceOrder::TYPE_BOOKING_ADDON,
                    'quantity' => $addon['quantity'],
                    'unit_price' => $addon['service']->price,
                    'subtotal' => $addon['subtotal'],
                    'status' => ServiceOrder::STATUS_COMPLETED,
                    'requested_by' => $request->user()->id,
                    'handled_by' => $request->user()->id,
                    'completed_at' => now(),
                ]);
            }

            if ($voucher) {
                $voucher->increment('used_count');
            }

            if ($initialPayment > 0) {
                Payment::create([
                    'reservation_id' => $reservation->id,
                    'payment_code' => Payment::generatePaymentCode(),
                    'amount' => $initialPayment,
                    'payment_type' => $initialPayment + 0.01 >= $grandTotal ? Payment::TYPE_FULL : Payment::TYPE_DP,
                    'payment_method' => $validated['initial_payment_method'] ?? Payment::METHOD_CASH,
                    'status' => Payment::STATUS_VERIFIED,
                    'verified_by' => $request->user()->id,
                    'verified_at' => now(),
                    'notes' => 'Pembayaran awal walk-in oleh resepsionis.',
                    'paid_at' => now(),
                ]);
            }

            return $reservation->recalculateTotals();
        });

        return redirect()
            ->route('receptionist.reservations.show', $reservation)
            ->with('success', "Reservasi walk-in {$reservation->booking_code} berhasil dibuat.");
    }

    public function show(Reservation $reservation): View
    {
        $reservation->load([
            'roomType',
            'room',
            'voucher',
            'creator',
            'payments.verifier',
            'serviceOrders.service',
            'serviceOrders.handler',
        ]);

        $assignableRooms = in_array($reservation->status, [
            Reservation::STATUS_PENDING,
            Reservation::STATUS_WAITING_VERIFICATION,
            Reservation::STATUS_CONFIRMED,
        ], true) ? $reservation->assignableRooms() : collect();

        $roomServices = $reservation->canOrderRoomService()
            ? Service::query()->where('is_active', true)->where('available_as_room_service', true)->orderBy('name')->get()
            : collect();

        return view('receptionist.reservations.show', compact(
            'reservation',
            'assignableRooms',
            'roomServices',
        ));
    }

    public function checkIn(Request $request, Reservation $reservation): RedirectResponse
    {
        if (! in_array($reservation->status, [
            Reservation::STATUS_PENDING,
            Reservation::STATUS_WAITING_VERIFICATION,
            Reservation::STATUS_CONFIRMED,
        ], true)) {
            return back()->with('error', 'Status reservasi ini tidak dapat diproses untuk check-in.');
        }

        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'customer_id_number' => ['nullable', 'string', 'max:50'],
        ]);

        DB::transaction(function () use ($reservation, $validated): void {
            $lockedReservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            if (! in_array($lockedReservation->status, [
                Reservation::STATUS_PENDING,
                Reservation::STATUS_WAITING_VERIFICATION,
                Reservation::STATUS_CONFIRMED,
            ], true)) {
                throw ValidationException::withMessages([
                    'room_id' => 'Status reservasi ini sudah berubah dan tidak dapat di-check-in.',
                ]);
            }

            $room = Room::query()->lockForUpdate()->findOrFail($validated['room_id']);
            $assignableIds = $lockedReservation->assignableRooms()->pluck('id')->all();

            if (
                $room->status !== Room::STATUS_AVAILABLE
                || (int) $room->room_type_id !== (int) $lockedReservation->room_type_id
                || ! in_array((int) $room->id, $assignableIds, true)
            ) {
                throw ValidationException::withMessages([
                    'room_id' => 'Unit kamar yang dipilih sudah tidak tersedia. Silakan pilih kamar lain.',
                ]);
            }

            $lockedReservation->room_id = $room->id;
            if (! empty($validated['customer_id_number'])) {
                $lockedReservation->customer_id_number = $validated['customer_id_number'];
            }
            $lockedReservation->status = Reservation::STATUS_CHECKED_IN;
            $lockedReservation->actual_check_in_at = now();
            $lockedReservation->save();

            $room->status = Room::STATUS_OCCUPIED;
            $room->save();
        });

        return redirect()
            ->route('receptionist.reservations.show', $reservation)
            ->with('success', "Check-in berhasil. Tamu ditempatkan di kamar {$reservation->fresh()->room?->room_number}.");
    }

    public function checkOut(Reservation $reservation): RedirectResponse
    {
        if ($reservation->status !== Reservation::STATUS_CHECKED_IN) {
            return back()->with('error', 'Hanya reservasi berstatus Check-In yang dapat diproses Check-Out.');
        }

        $reservation->recalculateTotals();
        $remaining = $reservation->remainingBalance();

        if ($remaining > 0.01) {
            return back()->with(
                'error',
                'Check-out belum dapat diproses karena masih terdapat sisa tagihan sebesar Rp '.number_format($remaining, 0, ',', '.').'. Silakan catat pelunasan terlebih dahulu.'
            );
        }

        DB::transaction(function () use ($reservation): void {
            $reservation->status = Reservation::STATUS_CHECKED_OUT;
            $reservation->actual_check_out_at = now();
            $reservation->save();

            if ($reservation->room) {
                $reservation->room->status = Room::STATUS_CLEANING;
                $reservation->room->save();
            }
        });

        return redirect()
            ->route('receptionist.reservations.show', $reservation)
            ->with('success', 'Check-out berhasil. Status kamar otomatis diubah menjadi Dibersihkan (Cleaning).');
    }

    public function cancel(Reservation $reservation): RedirectResponse
    {
        if (! $reservation->canBeCancelled()) {
            return back()->with('error', 'Reservasi ini sudah tidak dapat dibatalkan.');
        }

        DB::transaction(function () use ($reservation): void {
            $reservation->status = Reservation::STATUS_CANCELLED;
            $reservation->save();

            $reservation->serviceOrders()
                ->where('status', ServiceOrder::STATUS_PENDING)
                ->update(['status' => ServiceOrder::STATUS_CANCELLED]);

            $reservation->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->update([
                    'status' => Payment::STATUS_REJECTED,
                    'notes' => 'Dibatalkan bersamaan dengan pembatalan reservasi oleh resepsionis.',
                ]);

            if ($reservation->voucher_id && $reservation->voucher && $reservation->voucher->used_count > 0) {
                $reservation->voucher->decrement('used_count');
            }
        });

        return redirect()
            ->route('receptionist.reservations.show', $reservation)
            ->with('success', "Reservasi {$reservation->booking_code} berhasil dibatalkan.");
    }
}
