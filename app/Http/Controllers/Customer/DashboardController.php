<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $activeCheckedIn = null;
        $recentReservations = new Collection();
        $stats = [
            'total_bookings' => 0,
            'active_bookings' => 0,
            'unpaid_bookings' => 0,
        ];

        try {
            if (Schema::hasTable('reservations')) {
                $activeCheckedIn = Reservation::query()
                    ->with(['roomType', 'room', 'payments'])
                    ->where('user_id', $user->id)
                    ->where('status', Reservation::STATUS_CHECKED_IN)
                    ->latest('actual_check_in_at')
                    ->first();

                $recentReservations = Reservation::query()
                    ->with(['roomType', 'room', 'payments'])
                    ->where('user_id', $user->id)
                    ->latest()
                    ->limit(5)
                    ->get();

                $stats = [
                    'total_bookings' => Reservation::query()
                        ->where('user_id', $user->id)
                        ->count(),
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
            }
        } catch (Throwable) {
            // Fall back to empty state if tables are not yet ready.
        }

        return view('customer.dashboard', compact('activeCheckedIn', 'recentReservations', 'stats'));
    }
}
