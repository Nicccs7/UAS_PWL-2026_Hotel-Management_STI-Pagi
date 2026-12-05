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
        } else {
            $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END");
        }

        $payments = $query->latest('paid_at')->paginate(15)->withQueryString();

        return view('receptionist.payments.index', compact('payments'));
    }

    public function store(Request $request, Reservation $reservation): RedirectResponse
    {
        if ($reservation->status === Reservation::STATUS_CANCELLED) {
            return back()->with('error', 'Tidak dapat mencatat pembayaran pada reservasi yang dibatalkan.');
        }

        $reservation->recalculateTotals();
        $remaining = $reservation->remainingBalance();

        if ($remaining <= 0.0) {
            return back()->with('error', 'Tagihan reservasi ini sudah lunas.');
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1000', 'max:'.$remaining],
            'payment_type' => ['required', Rule::in([Payment::TYPE_DP, Payment::TYPE_FULL, Payment::TYPE_SETTLEMENT])],
            'payment_method' => ['required', Rule::in([Payment::METHOD_CASH, Payment::METHOD_BANK_TRANSFER, Payment::METHOD_QRIS])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $staff = $request->user();

        DB::transaction(function () use ($reservation, $validated, $staff): void {
            Payment::create([
                'reservation_id' => $reservation->id,
                'payment_code' => Payment::generatePaymentCode(),
                'amount' => $validated['amount'],
                'payment_type' => $validated['payment_type'],
                'payment_method' => $validated['payment_method'],
                'status' => Payment::STATUS_VERIFIED,
                'verified_by' => $staff->id,
                'verified_at' => now(),
                'notes' => $validated['notes'] ?? null,
                'paid_at' => now(),
            ]);

            $reservation->recalculateTotals();
        });

        return back()->with('success', 'Pembayaran berhasil dicatat dan langsung terverifikasi.');
    }

    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->status !== Payment::STATUS_PENDING) {
            return back()->with('error', 'Pembayaran ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($request, $payment): void {
            $payment->update([
                'status' => Payment::STATUS_VERIFIED,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            $payment->reservation->recalculateTotals();
        });

        return back()->with('success', "Pembayaran {$payment->payment_code} berhasil diverifikasi.");
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->status !== Payment::STATUS_PENDING) {
            return back()->with('error', 'Pembayaran ini sudah diproses sebelumnya.');
        }

        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $payment, $validated): void {
            $payment->update([
                'status' => Payment::STATUS_REJECTED,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'notes' => $validated['notes'],
            ]);

            $reservation = $payment->reservation;
            $hasPendingPayment = $reservation->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->exists();

            if (
                $reservation->status === Reservation::STATUS_WAITING_VERIFICATION
                && ! $hasPendingPayment
                && $reservation->verifiedPaidAmount() <= 0.0
            ) {
                $reservation->update(['status' => Reservation::STATUS_PENDING]);
            }
        });

        return back()->with('success', "Pembayaran {$payment->payment_code} ditolak.");
    }
}
