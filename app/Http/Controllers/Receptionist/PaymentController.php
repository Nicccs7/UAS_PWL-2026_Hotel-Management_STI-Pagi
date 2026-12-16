<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Payment::query()->with(['reservation.roomType', 'verifier']);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('method')) {
            $query->where('payment_method', (string) $request->input('method'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search): void {
                $q->where('payment_code', 'like', "%{$search}%")
                    ->orWhereHas('reservation', function ($r) use ($search): void {
                        $r->where('booking_code', 'like', "%{$search}%")
                            ->orWhere('customer_name', 'like', "%{$search}%");
                    });
            });
        }

        $payments = $query->latest('paid_at')->paginate(15)->withQueryString();
        $pendingCount = Payment::query()->where('status', Payment::STATUS_PENDING)->count();

        return view('receptionist.payments.index', compact('payments', 'pendingCount'));
    }

    public function store(Request $request, Reservation $reservation): RedirectResponse
    {
        if (in_array($reservation->status, [Reservation::STATUS_CANCELLED, Reservation::STATUS_CHECKED_OUT], true)) {
            return back()->with('error', 'Tidak dapat mencatat pembayaran untuk reservasi yang sudah selesai atau dibatalkan.');
        }

        $remaining = $reservation->remainingBalance();
        if ($remaining <= 0.01) {
            return back()->with('error', 'Tagihan reservasi ini sudah lunas.');
        }

        $minAmount = $remaining < 1000 ? 1 : 1000;

        $validated = $request->validate([
            'amount' => ['required', 'numeric', "min:{$minAmount}", "max:{$remaining}"],
            'payment_type' => ['required', Rule::in([Payment::TYPE_DP, Payment::TYPE_FULL, Payment::TYPE_SETTLEMENT])],
            'payment_method' => ['required', Rule::in([Payment::METHOD_CASH, Payment::METHOD_QRIS, Payment::METHOD_BANK_TRANSFER])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $reservation, $validated): void {
            Payment::create([
                'reservation_id' => $reservation->id,
                'payment_code' => Payment::generatePaymentCode(),
                'amount' => round((float) $validated['amount'], 2),
                'payment_type' => $validated['payment_type'],
                'payment_method' => $validated['payment_method'],
                'status' => Payment::STATUS_VERIFIED,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'notes' => $validated['notes'] ?? 'Dicatat langsung oleh resepsionis.',
                'paid_at' => now(),
            ]);

            $reservation->recalculateTotals();
        });

        return back()->with('success', 'Pembayaran sebesar Rp '.number_format((float) $validated['amount'], 0, ',', '.').' berhasil dicatat dan diverifikasi.');
    }

    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->status !== Payment::STATUS_PENDING) {
            return back()->with('error', 'Transaksi pembayaran ini sudah diproses sebelumnya.');
        }

        if ($payment->reservation?->status === Reservation::STATUS_CANCELLED) {
            return back()->with('error', 'Tidak dapat memverifikasi pembayaran untuk reservasi yang sudah dibatalkan.');
        }

        DB::transaction(function () use ($request, $payment): void {
            $payment->status = Payment::STATUS_VERIFIED;
            $payment->verified_by = $request->user()->id;
            $payment->verified_at = now();
            $payment->save();

            $payment->reservation?->recalculateTotals();
        });

        return back()->with('success', "Pembayaran {$payment->payment_code} berhasil diverifikasi.");
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->status !== Payment::STATUS_PENDING) {
            return back()->with('error', 'Transaksi pembayaran ini sudah diproses sebelumnya.');
        }

        if ($payment->reservation?->status === Reservation::STATUS_CANCELLED) {
            return back()->with('error', 'Tidak dapat memverifikasi pembayaran untuk reservasi yang sudah dibatalkan.');
        }

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $payment, $validated): void {
            $payment->status = Payment::STATUS_REJECTED;
            $payment->verified_by = $request->user()->id;
            $payment->verified_at = now();
            if (! empty($validated['notes'])) {
                $payment->notes = $validated['notes'];
            }
            $payment->save();

            $reservation = $payment->reservation;
            if ($reservation) {
                $reservation->recalculateTotals();

                $hasOtherPending = $reservation->payments()
                    ->where('status', Payment::STATUS_PENDING)
                    ->exists();

                if ($reservation->status === Reservation::STATUS_WAITING_VERIFICATION && ! $hasOtherPending) {
                    $reservation->status = Reservation::STATUS_PENDING;
                    $reservation->save();
                }
            }
        });

        return back()->with('success', "Pembayaran {$payment->payment_code} telah ditolak.");
    }
}
