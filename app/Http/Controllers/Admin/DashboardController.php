<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();

        $totalRooms = Room::query()->where('status', '!=', Room::STATUS_MAINTENANCE)->count();
        $occupiedRooms = Room::query()->where('status', Room::STATUS_OCCUPIED)->count();
        $occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0.0;

        $monthlyRevenue = (float) Payment::query()
            ->where('status', Payment::STATUS_VERIFIED)
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->sum('amount');

        $stats = [
            'monthly_revenue' => $monthlyRevenue,
            'occupancy_rate' => $occupancyRate,
            'total_rooms' => $totalRooms,
            'occupied_rooms' => $occupiedRooms,
            'monthly_reservations' => Reservation::query()
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->count(),
            'total_customers' => User::query()->where('role', User::ROLE_CUSTOMER)->count(),
        ];

        $monthlyRevenueChart = [];

        for ($i = 5; $i >= 0; $i--) {
            $period = $now->copy()->subMonths($i);
            $revenue = (float) Payment::query()
                ->where('status', Payment::STATUS_VERIFIED)
                ->whereBetween('paid_at', [$period->copy()->startOfMonth(), $period->copy()->endOfMonth()])
                ->sum('amount');

            $monthlyRevenueChart[] = [
                'label' => $period->format('M Y'),
                'revenue' => $revenue,
            ];
        }

        $popularRoomTypes = RoomType::query()
            ->withCount([
                'reservations' => fn ($q) => $q->where('status', '!=', Reservation::STATUS_CANCELLED),
            ])
            ->orderByDesc('reservations_count')
            ->get();

        $recentReservations = Reservation::query()
            ->with(['roomType', 'room'])
            ->latest()
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'monthlyRevenueChart',
            'popularRoomTypes',
            'recentReservations',
        ));
    }
}
