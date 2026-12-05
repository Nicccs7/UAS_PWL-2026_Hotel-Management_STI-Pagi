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
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function index(Request $request): View
    {
        $query = Reservation::query()->with(['roomType', 'room', 'user', 'payments']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search): void {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', (string) $request->input('payment_status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('check_in_date', '>=', (string) $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('check_in_date', '<=', (string) $request->input('date_to'));
        }

        $reservations = $query->latest()->paginate(15)->withQueryString();

        return view('receptionist.reservations.index', compact('reservations'));
    }

    public function create(): View
    {
        $roomTypes = RoomType::query()
            ->with(['rooms' => fn ($q) => $q->where('status', Room::STATUS_AVAILABLE)->orderBy('room_number')])
            ->where('is_active', true)
            ->orderBy('base_price')
            ->get();

        $bookingAddons = Service::query()
            ->where('is_active', true)
            ->where('available_at_booking', true)
            ->orderBy('name')
            ->get();

        return view('receptionist.reservations.create', compact('roomTypes', 'bookingAddons'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'check_in_date' => ['required', 'date', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'total_guests' => ['required', 'integer', 'min:1'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_id_number' => ['nullable', 'string', 'max:50'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
            'voucher_code' => ['nullable', 'string', 'max:40'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['nullable', 'integer', 'min:0', 'max:50'],
            'initial_payment_amount' => ['nullable', 'numeric', 'min:0'],
            'initial_payment_method' => ['nullable', Rule::in([Payment::METHOD_CASH, Payment::METHOD_BANK_TRANSFER, Payment::METHOD_QRIS])],
            'check_in_now' => ['nullable', 'boolean'],
        ]);

        $roomType = RoomType::query()->findOrFail($validated['room_type_id']);

        if ((int) $validated['total_guests'] > $roomType->capacity) {
            return back()
                ->withErrors(['total_guests' => "Maksimal kapasitas tipe kamar ini adalah {$roomType->capacity} tamu."])
                ->withInput();
        }

        $checkIn = Carbon::parse($validated['check_in_date']);
        $checkOut = Carbon::parse($validated['check_out_date']);

        if ($roomType->availableRoomsCount($checkIn, $checkOut) < 1) {
            return back()
                ->withErrors(['room_type_id' => 'Tidak ada kamar tersedia untuk tipe dan rentang tanggal tersebut.'])
                ->withInput();
        }

        $assignedRoom = null;

        if (! empty($validated['room_id'])) {
            $assignedRoom = Room::query()
                ->where('id', $validated['room_id'])
                ->where('room_type_id', $roomType->id)
                ->where('status', Room::STATUS_AVAILABLE)
                ->first();

            if (! $assignedRoom) {
                return back()
                    ->withErrors(['room_id' => 'Kamar fisik yang dipilih tidak tersedia atau tidak sesuai tipe kamar.'])
                    ->withInput();
            }
        }

        $checkInNow = $request->boolean('check_in_now');

        if ($checkInNow && ! $assignedRoom) {
            return back()
                ->withErrors(['room_id' => 'Pilih nomor kamar fisik untuk langsung melakukan Check-In.'])
                ->withInput();
        }

        $totalNights = max(1, (int) $checkIn->diffInDays($checkOut));
        $roomPricePerNight = (float) $roomType->base_price;
        $roomSubtotal = round($roomPricePerNight * $totalNights, 2);

        $selectedAddons = [];
        $serviceSubtotal = 0.0;

        if (! empty($validated['addons'])) {
            $addonIds = array_keys(array_filter($validated['addons'], fn ($qty): bool => (int) $qty > 0));

            if ($addonIds !== []) {
                $services = Service::query()
                    ->whereIn('id', $addonIds)
                    ->where('is_active', true)
                    ->where('available_at_booking', true)
                    ->get()
                    ->keyBy('id');

                foreach ($addonIds as $serviceId) {
                    $service = $services->get((int) $serviceId);
                    $qty = (int) $validated['addons'][$serviceId];

                    if (! $service || $qty <= 0) {
                        continue;
                    }

                    $subtotal = round((float) $service->price * $qty, 2);
                    $serviceSubtotal += $subtotal;
                    $selectedAddons[] = [
                        'service' => $service,
                        'quantity' => $qty,
                        'unit_price' => (float) $service->price,
                        'subtotal' => $subtotal,
                    ];
                }
            }
        }

        $voucher = null;
        $discountAmount = 0.0;

        if (! empty($validated['voucher_code'])) {
            $voucher = Voucher::query()
                ->where('code', strtoupper(trim($validated['voucher_code'])))
                ->first();

            if (! $voucher) {
                return back()
                    ->withErrors(['voucher_code' => 'Kode voucher tidak ditemukan.'])
                    ->withInput();
            }

            $voucherError = $voucher->validationError($roomSubtotal + $serviceSubtotal);

            if ($voucherError !== null) {
                return back()
                    ->withErrors(['voucher_code' => $voucherError])
                    ->withInput();
            }

            $discountAmount = $voucher->calculateDiscount($roomSubtotal + $serviceSubtotal);
        }

        $grandTotal = max(0.0, round($roomSubtotal + $serviceSubtotal - $discountAmount, 2));
        $initialPayment = (float) ($validated['initial_payment_amount'] ?? 0);

        if ($initialPayment > $grandTotal) {
            return back()
                ->withErrors(['initial_payment_amount' => 'Nominal pembayaran awal tidak boleh melebihi total tagihan.'])
                ->withInput();
        }

        $staff = $request->user();

        $reservation = DB::transaction(function () use (
            $validated,
            $staff,
            $roomType,
            $assignedRoom,
            $voucher,
            $checkIn,
            $checkOut,
            $totalNights,
            $roomPricePerNight,
            $roomSubtotal,
            $serviceSubtotal,
            $discountAmount,
            $grandTotal,
            $selectedAddons,
            $initialPayment,
            $checkInNow,
        ): Reservation {
            $initialStatus = match (true) {
                $checkInNow => Reservation::STATUS_CHECKED_IN,
                $initialPayment > 0 => Reservation::STATUS_CONFIRMED,
                default => Reservation::STATUS_PENDING,
            };

            $reservation = Reservation::create([
                'booking_code' => Reservation::generateBookingCode(),
                'room_type_id' => $roomType->id,
                'room_id' => $assignedRoom?->id,
                'voucher_id' => $voucher?->id,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'] ?? null,
                'customer_phone' => $validated['customer_phone'],
                'customer_id_number' => $validated['customer_id_number'] ?? null,
                'check_in_date' => $checkIn->toDateString(),
                'check_out_date' => $checkOut->toDateString(),
                'actual_check_in_at' => $checkInNow ? now() : null,
                'total_nights' => $totalNights,
                'total_guests' => (int) $validated['total_guests'],
                'room_price_per_night' => $roomPricePerNight,
                'room_subtotal' => $roomSubtotal,
                'service_subtotal' => $serviceSubtotal,
                'discount_amount' => $discountAmount,
                'grand_total' => $grandTotal,
                'status' => $initialStatus,
                'payment_status' => Reservation::PAYMENT_UNPAID,
                'special_requests' => $validated['special_requests'] ?? null,
                'created_by' => $staff->id,
            ]);

            foreach ($selectedAddons as $item) {
                ServiceOrder::create([
                    'reservation_id' => $reservation->id,
                    'service_id' => $item['service']->id,
                    'order_type' => ServiceOrder::TYPE_BOOKING_ADDON,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                    'status' => ServiceOrder::STATUS_PENDING,
                    'requested_by' => $staff->id,
                ]);
            }

            if ($voucher !== null) {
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
                    'verified_by' => $staff->id,
                    'verified_at' => now(),
                    'paid_at' => now(),
                ]);
            }

            if ($checkInNow && $assignedRoom) {
                $assignedRoom->update(['status' => Room::STATUS_OCCUPIED]);
            }

            return $reservation->recalculateTotals();
        });

        return redirect()
            ->route('receptionist.reservations.show', $reservation)
            ->with('success', 'Reservasi walk-in berhasil dibuat.');
    }

    public function show(Reservation $reservation): View
    {
        $reservation->load([
            'user',
            'roomType.facilities',
            'room',
            'voucher',
            'creator',
            'serviceOrders.service',
            'serviceOrders.handler',
            'payments.verifier',
        ]);

        $assignableRooms = $reservation->assignableRooms();

        $roomServices = Service::query()
            ->where('is_active', true)
            ->where('available_as_room_service', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return view('receptionist.reservations.show', compact(
            'reservation',
            'assignableRooms',
            'roomServices',
        ));
    }

    public function checkIn(Request $request, Reservation $reservation): RedirectResponse
    {
        if (! in_array($reservation->status, [Reservation::STATUS_CONFIRMED, Reservation::STATUS_PENDING, Reservation::STATUS_WAITING_VERIFICATION], true)) {
            return back()->with('error', 'Status reservasi tidak valid untuk proses Check-In.');
        }

        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'customer_id_number' => ['required', 'string', 'max:50'],
        ]);

        $room = $reservation->assignableRooms()->firstWhere('id', (int) $validated['room_id']);

        if (! $room) {
            return back()->withErrors(['room_id' => 'Kamar fisik yang dipilih tidak tersedia untuk tipe kamar ini.']);
        }

        DB::transaction(function () use ($reservation, $room, $validated): void {
            $reservation->update([
                'room_id' => $room->id,
                'customer_id_number' => $validated['customer_id_number'],
                'actual_check_in_at' => now(),
                'status' => Reservation::STATUS_CHECKED_IN,
            ]);

            $room->update(['status' => Room::STATUS_OCCUPIED]);
        });

        return back()->with('success', "Tamu berhasil Check-In ke Kamar {$room->room_number}.");
    }

    public function checkOut(Reservation $reservation): RedirectResponse
    {
        if ($reservation->status !== Reservation::STATUS_CHECKED_IN) {
            return back()->with('error', 'Hanya reservasi yang sedang Check-In yang dapat di-Check-Out.');
        }

        $reservation->recalculateTotals();

        $hasUnfinishedRoomService = $reservation->serviceOrders()
            ->where('order_type', ServiceOrder::TYPE_ROOM_SERVICE)
            ->whereIn('status', [ServiceOrder::STATUS_PENDING, ServiceOrder::STATUS_IN_PROGRESS])
            ->exists();

        if ($hasUnfinishedRoomService) {
            return back()->with('error', 'Masih ada pesanan Room Service yang belum diselesaikan atau dibatalkan.');
        }

        if ($reservation->remainingBalance() > 0.0) {
            return back()->with('error', 'Tagihan belum lunas. Harap catat pelunasan terlebih dahulu sebelum Check-Out.');
        }

        DB::transaction(function () use ($reservation): void {
            $reservation->update([
                'actual_check_out_at' => now(),
                'status' => Reservation::STATUS_CHECKED_OUT,
            ]);

            if ($reservation->room) {
                $reservation->room->update(['status' => Room::STATUS_CLEANING]);
            }
        });

        return back()->with('success', 'Proses Check-Out selesai. Status kamar diperbarui menjadi Perlu Dibersihkan.');
    }

    public function cancel(Reservation $reservation): RedirectResponse
    {
        if (! $reservation->canBeCancelled()) {
            return back()->with('error', 'Reservasi yang sudah Check-In atau Check-Out tidak dapat dibatalkan.');
        }

        $reservation->update([
            'status' => Reservation::STATUS_CANCELLED,
        ]);

        return back()->with('success', 'Reservasi berhasil dibatalkan.');
    }

    public function invoice(Reservation $reservation): Response
    {
        $reservation->load([
            'roomType.facilities',
            'room',
            'voucher',
            'serviceOrders.service',
            'payments.verifier',
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('pdf.invoice', compact('reservation'))->render());
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="invoice-'.$reservation->booking_code.'.pdf"',
        ]);
    }
}
