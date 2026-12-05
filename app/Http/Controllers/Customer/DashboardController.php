<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $activeCheckedIn = Reservation::query()
            ->with(['roomType', 'room'])
            ->where('user_id', $user->id)
            ->where('status', Reservation::STATUS_CHECKED_IN)
            ->latest()
            ->first();

        $recentReservations = Reservation::query()
            ->with(['roomType', 'room', 'payments'])
            ->where('user_id', $user->id)
            ->latest()
            ->limit(5)
            ->get();

        $stats = [
            'total_bookings' => Reservation::query()->where('user_id', $user->id)->count(),
            'active_bookings' => Reservation::query()
                ->where('user_id', $user->id)
                ->whereIn('status', Reservation::ACTIVE_STATUSES)
                ->count(),
            'unpaid_bookings' => Reservation::query()
                ->where('user_id', $user->id)
                ->whereIn('status', Reservation::ACTIVE_STATUSES)
                ->where('payment_status', '!=', Reservation::PAYMENT_PAID)
                ->count(),
        ];

        return view('customer.dashboard', compact('activeCheckedIn', 'recentReservations', 'stats'));
    }
}
