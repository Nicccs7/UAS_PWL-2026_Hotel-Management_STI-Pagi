<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\RoomType;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Models\Voucher;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $query = Reservation::query()
            ->with(['roomType', 'room', 'payments'])
            ->where('user_id', $request->user()->id);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $reservations = $query->latest()->paginate(10)->withQueryString();

        return view('customer.bookings.index', compact('reservations'));
    }

    public function create(Request $request): View
    {
        $roomTypes = RoomType::query()
            ->with('facilities')
            ->where('is_active', true)
            ->orderBy('base_price')
            ->get();

        $bookingAddons = Service::query()
            ->where('is_active', true)
            ->where('available_at_booking', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $selectedRoomTypeId = $request->integer('room_type_id') ?: null;
        $checkInDate = $request->filled('check_in_date')
            ? (string) $request->input('check_in_date')
            : Carbon::today()->toDateString();
        $checkOutDate = $request->filled('check_out_date')
            ? (string) $request->input('check_out_date')
            : Carbon::tomorrow()->toDateString();

        return view('customer.bookings.create', compact(
            'roomTypes',
            'bookingAddons',
            'selectedRoomTypeId',
            'checkInDate',
            'checkOutDate',
        ));
    }

    public function checkVoucher(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        $voucher = Voucher::query()
            ->where('code', strtoupper(trim($validated['code'])))
            ->first();

        if (! $voucher) {
            return response()->json([
                'valid' => false,
                'message' => 'Kode voucher tidak ditemukan.',
            ], 422);
        }

        $error = $voucher->validationError((float) $validated['subtotal']);

        if ($error !== null) {
            return response()->json([
                'valid' => false,
                'message' => $error,
            ], 422);
        }

        $discount = $voucher->calculateDiscount((float) $validated['subtotal']);

        return response()->json([
            'valid' => true,
            'voucher_name' => $voucher->name,
            'discount_amount' => $discount,
            'message' => 'Voucher valid dan berhasil diterapkan.',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'check_in_date' => ['required', 'date', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'total_guests' => ['required', 'integer', 'min:1'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
            'voucher_code' => ['nullable', 'string', 'max:40'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['nullable', 'integer', 'min:0', 'max:50'],
        ]);

        $roomType = RoomType::query()
            ->where('id', $validated['room_type_id'])
            ->where('is_active', true)
            ->firstOrFail();

        if ((int) $validated['total_guests'] > $roomType->capacity) {
            return back()
                ->withErrors(['total_guests' => "Maksimal kapasitas tipe kamar ini adalah {$roomType->capacity} tamu."])
                ->withInput();
        }

        $checkIn = Carbon::parse($validated['check_in_date']);
        $checkOut = Carbon::parse($validated['check_out_date']);

        if ($roomType->availableRoomsCount($checkIn, $checkOut) < 1) {
            return back()
                ->withErrors(['check_in_date' => 'Kamar untuk tipe dan tanggal tersebut tidak tersedia.'])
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
        $user = $request->user();

        $reservation = DB::transaction(function () use (
            $validated,
            $user,
            $roomType,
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
        ): Reservation {
            $reservation = Reservation::create([
                'booking_code' => Reservation::generateBookingCode(),
                'user_id' => $user->id,
                'room_type_id' => $roomType->id,
                'voucher_id' => $voucher?->id,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'] ?? $user->email,
                'customer_phone' => $validated['customer_phone'],
                'check_in_date' => $checkIn->toDateString(),
                'check_out_date' => $checkOut->toDateString(),
                'total_nights' => $totalNights,
                'total_guests' => (int) $validated['total_guests'],
                'room_price_per_night' => $roomPricePerNight,
                'room_subtotal' => $roomSubtotal,
                'service_subtotal' => $serviceSubtotal,
                'discount_amount' => $discountAmount,
                'grand_total' => $grandTotal,
                'status' => Reservation::STATUS_PENDING,
                'payment_status' => Reservation::PAYMENT_UNPAID,
                'special_requests' => $validated['special_requests'] ?? null,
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
                    'requested_by' => $user->id,
                ]);
            }

            if ($voucher !== null) {
                $voucher->increment('used_count');
            }

            return $reservation;
        });

        return redirect()
            ->route('customer.bookings.show', $reservation->booking_code)
            ->with('success', 'Reservasi berhasil dibuat. Silakan upload bukti pembayaran.');
    }

    public function show(Request $request, string $bookingCode): View
    {
        $reservation = $this->findOwnedReservation($request, $bookingCode);

        return view('customer.bookings.show', compact('reservation'));
    }

    public function cancel(Request $request, string $bookingCode): RedirectResponse
    {
        $reservation = $this->findOwnedReservation($request, $bookingCode);

        if ($reservation->status !== Reservation::STATUS_PENDING) {
            return back()->with('error', 'Hanya reservasi berstatus pending yang dapat dibatalkan sendiri.');
        }

        $reservation->update([
            'status' => Reservation::STATUS_CANCELLED,
        ]);

        return back()->with('success', 'Reservasi berhasil dibatalkan.');
    }

    public function uploadPayment(Request $request, string $bookingCode): RedirectResponse
    {
        $reservation = $this->findOwnedReservation($request, $bookingCode);

        if (in_array($reservation->status, [Reservation::STATUS_CANCELLED, Reservation::STATUS_CHECKED_OUT], true)) {
            return back()->with('error', 'Reservasi ini tidak dapat menerima pembayaran baru.');
        }

        $remaining = $reservation->remainingBalance();

        if ($remaining <= 0.0) {
            return back()->with('error', 'Tagihan reservasi ini sudah lunas.');
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1000', 'max:'.$remaining],
            'payment_type' => ['required', Rule::in([Payment::TYPE_DP, Payment::TYPE_FULL, Payment::TYPE_SETTLEMENT])],
            'payment_method' => ['required', Rule::in([Payment::METHOD_BANK_TRANSFER, Payment::METHOD_QRIS])],
            'proof_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $proofPath = $request->file('proof_image')->store('payment-proofs', 'public');

        DB::transaction(function () use ($reservation, $validated, $proofPath): void {
            Payment::create([
                'reservation_id' => $reservation->id,
                'payment_code' => Payment::generatePaymentCode(),
                'amount' => $validated['amount'],
                'payment_type' => $validated['payment_type'],
                'payment_method' => $validated['payment_method'],
                'proof_image' => $proofPath,
                'status' => Payment::STATUS_PENDING,
                'notes' => $validated['notes'] ?? null,
                'paid_at' => now(),
            ]);

            if ($reservation->status === Reservation::STATUS_PENDING) {
                $reservation->update(['status' => Reservation::STATUS_WAITING_VERIFICATION]);
            }
        });

        return back()->with('success', 'Bukti pembayaran berhasil diupload dan menunggu verifikasi resepsionis.');
    }

    public function invoice(Request $request, string $bookingCode): Response
    {
        $reservation = $this->findOwnedReservation($request, $bookingCode);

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

    private function findOwnedReservation(Request $request, string $bookingCode): Reservation
    {
        return Reservation::query()
            ->with(['roomType.facilities', 'room', 'voucher', 'serviceOrders.service', 'payments.verifier'])
            ->where('booking_code', $bookingCode)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
    }
}
