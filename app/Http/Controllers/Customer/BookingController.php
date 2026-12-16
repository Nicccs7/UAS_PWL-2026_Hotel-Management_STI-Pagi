<?php

namespace App\Http\Controllers\Customer;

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

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Reservation::query()
            ->with(['roomType', 'room', 'payments'])
            ->where('user_id', $user->id);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search): void {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhereHas('roomType', function ($rt) use ($search): void {
                        $rt->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', (string) $request->input('payment_status'));
        }

        $reservations = $query->latest()->paginate(10)->withQueryString();

        return view('customer.bookings.index', compact('reservations'));
    }

    public function create(Request $request): View
    {
        $roomTypes = RoomType::query()
            ->with('facilities')
            ->withCount([
                'rooms as operational_rooms_count' => fn ($q) => $q->where('status', '!=', Room::STATUS_MAINTENANCE),
            ])
            ->where('is_active', true)
            ->orderBy('base_price')
            ->get();

        $addonServices = Service::query()
            ->where('is_active', true)
            ->where('available_at_booking', true)
            ->orderBy('name')
            ->get();

        $prefill = [
            'room_type_id' => $request->query('room_type_id'),
            'check_in_date' => $request->query('check_in'),
            'check_out_date' => $request->query('check_out'),
            'total_guests' => $request->query('guests'),
        ];

        return view('customer.bookings.create', compact('roomTypes', 'addonServices', 'prefill'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_id_number' => ['nullable', 'string', 'max:50'],
            'check_in_date' => ['required', 'date', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'total_guests' => ['required', 'integer', 'min:1', 'max:20'],
            'voucher_code' => ['nullable', 'string', 'max:40'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
            'addon_quantities' => ['nullable', 'array'],
            'addon_quantities.*' => ['nullable', 'integer', 'min:0', 'max:50'],
        ]);

        $checkIn = Carbon::parse($validated['check_in_date']);
        $checkOut = Carbon::parse($validated['check_out_date']);
        $totalNights = max(1, (int) $checkIn->diffInDays($checkOut));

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

        $user = $request->user();

        $reservation = DB::transaction(function () use (
            $user,
            $validated,
            $checkIn,
            $checkOut,
            $totalNights,
            $serviceSubtotal,
            $selectedAddons,
        ): Reservation {
            $roomType = RoomType::query()
                ->where('is_active', true)
                ->lockForUpdate()
                ->find($validated['room_type_id']);

            if (! $roomType) {
                throw ValidationException::withMessages([
                    'room_type_id' => 'Tipe kamar yang dipilih saat ini tidak tersedia.',
                ]);
            }

            if ((int) $validated['total_guests'] > $roomType->capacity) {
                throw ValidationException::withMessages([
                    'total_guests' => "Kapasitas maksimal untuk {$roomType->name} adalah {$roomType->capacity} tamu.",
                ]);
            }

            if ($roomType->availableRoomsCount($checkIn, $checkOut) <= 0) {
                throw ValidationException::withMessages([
                    'room_type_id' => "Maaf, tidak ada kamar {$roomType->name} yang tersedia pada tanggal tersebut.",
                ]);
            }

            $roomSubtotal = round((float) $roomType->base_price * $totalNights, 2);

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

            $reservation = Reservation::create([
                'booking_code' => Reservation::generateBookingCode(),
                'user_id' => $user->id,
                'room_type_id' => $roomType->id,
                'voucher_id' => $voucher?->id,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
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
                'created_by' => $user->id,
            ]);

            foreach ($selectedAddons as $addon) {
                ServiceOrder::create([
                    'reservation_id' => $reservation->id,
                    'service_id' => $addon['service']->id,
                    'order_type' => ServiceOrder::TYPE_BOOKING_ADDON,
                    'quantity' => $addon['quantity'],
                    'unit_price' => $addon['service']->price,
                    'subtotal' => $addon['subtotal'],
                    'status' => ServiceOrder::STATUS_PENDING,
                    'requested_by' => $user->id,
                ]);
            }

            if ($voucher) {
                $voucher->increment('used_count');
            }

            return $reservation->recalculateTotals();
        });

        return redirect()
            ->route('customer.bookings.show', $reservation)
            ->with('success', "Reservasi {$reservation->booking_code} berhasil dibuat. Silakan unggah bukti pembayaran untuk konfirmasi.");
    }

    public function show(Request $request, Reservation $reservation): View
    {
        $this->ensureOwnedByUser($request, $reservation);

        $reservation->load([
            'roomType.facilities',
            'room',
            'voucher',
            'payments' => fn ($q) => $q->latest('paid_at'),
            'payments.verifier',
            'serviceOrders.service',
        ]);

        $verifiedPaid = $reservation->verifiedPaidAmount();
        $pendingPaymentAmount = (float) $reservation->payments
            ->where('status', Payment::STATUS_PENDING)
            ->sum('amount');
        $remaining = $reservation->remainingBalance();
        $payableRemaining = max(0.0, round($remaining - $pendingPaymentAmount, 2));

        return view('customer.bookings.show', compact(
            'reservation',
            'verifiedPaid',
            'pendingPaymentAmount',
            'remaining',
            'payableRemaining',
        ));
    }

    public function storePayment(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->ensureOwnedByUser($request, $reservation);

        if (in_array($reservation->status, [Reservation::STATUS_CANCELLED, Reservation::STATUS_CHECKED_OUT], true)) {
            return back()->with('error', 'Tidak dapat mengunggah pembayaran untuk reservasi yang sudah selesai atau dibatalkan.');
        }

        $remaining = $reservation->remainingBalance();
        if ($remaining <= 0.01) {
            return back()->with('error', 'Tagihan reservasi ini sudah lunas.');
        }

        $pendingPaymentAmount = (float) $reservation->payments()
            ->where('status', Payment::STATUS_PENDING)
            ->sum('amount');
        $payableRemaining = max(0.0, round($remaining - $pendingPaymentAmount, 2));

        if ($payableRemaining <= 0.01) {
            return back()->with('error', 'Bukti pembayaran Anda sebelumnya masih menunggu verifikasi resepsionis.');
        }

        $minAmount = $payableRemaining < 1000 ? 1 : 1000;

        $validated = $request->validate([
            'amount' => ['required', 'numeric', "min:{$minAmount}", "max:{$payableRemaining}"],
            'payment_type' => ['required', Rule::in([Payment::TYPE_DP, Payment::TYPE_FULL, Payment::TYPE_SETTLEMENT])],
            'payment_method' => ['required', Rule::in([Payment::METHOD_BANK_TRANSFER, Payment::METHOD_QRIS])],
            'proof_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $proofPath = $request->file('proof_image')->store('payment-proofs', 'public');

        DB::transaction(function () use ($reservation, $validated, $proofPath): void {
            Payment::create([
                'reservation_id' => $reservation->id,
                'payment_code' => Payment::generatePaymentCode(),
                'amount' => round((float) $validated['amount'], 2),
                'payment_type' => $validated['payment_type'],
                'payment_method' => $validated['payment_method'],
                'proof_image' => $proofPath,
                'status' => Payment::STATUS_PENDING,
                'notes' => $validated['notes'] ?? null,
                'paid_at' => now(),
            ]);

            if ($reservation->status === Reservation::STATUS_PENDING) {
                $reservation->status = Reservation::STATUS_WAITING_VERIFICATION;
                $reservation->save();
            }
        });

        return redirect()
            ->route('customer.bookings.show', $reservation)
            ->with('success', 'Bukti pembayaran berhasil dikirim. Mohon tunggu verifikasi dari resepsionis.');
    }

    public function cancel(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->ensureOwnedByUser($request, $reservation);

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
                    'notes' => 'Dibatalkan bersamaan dengan pembatalan reservasi oleh tamu.',
                ]);

            if ($reservation->voucher_id && $reservation->voucher && $reservation->voucher->used_count > 0) {
                $reservation->voucher->decrement('used_count');
            }
        });

        return redirect()
            ->route('customer.bookings.show', $reservation)
            ->with('success', "Reservasi {$reservation->booking_code} berhasil dibatalkan.");
    }

    private function ensureOwnedByUser(Request $request, Reservation $reservation): void
    {
        abort_unless((int) $reservation->user_id === (int) $request->user()->id, 403);
    }
}
