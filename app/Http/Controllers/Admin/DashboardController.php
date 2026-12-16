<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    public function index(): View
    {
        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();

        $stats = [
            'monthly_revenue' => 0.0,
            'occupancy_rate' => 0.0,
            'total_rooms' => 0,
            'available_rooms' => 0,
            'occupied_rooms' => 0,
            'cleaning_rooms' => 0,
            'maintenance_rooms' => 0,
            'monthly_reservations' => 0,
            'pending_payments' => 0,
            'total_customers' => 0,
            'total_staff' => 0,
        ];

        $monthlyRevenueChart = [];
        for ($i = 5; $i >= 0; $i--) {
            $period = $now->copy()->subMonths($i);
            $monthlyRevenueChart[] = [
                'label' => $period->translatedFormat('M Y'),
                'revenue' => 0.0,
            ];
        }

        $popularRoomTypes = new Collection();
        $recentReservations = new Collection();

        try {
            if (Schema::hasTable('rooms')) {
                $availableRooms = Room::query()->where('status', Room::STATUS_AVAILABLE)->count();
                $occupiedRooms = Room::query()->where('status', Room::STATUS_OCCUPIED)->count();
                $cleaningRooms = Room::query()->where('status', Room::STATUS_CLEANING)->count();
                $maintenanceRooms = Room::query()->where('status', Room::STATUS_MAINTENANCE)->count();
                $operationalRooms = $availableRooms + $occupiedRooms + $cleaningRooms;

                $stats['total_rooms'] = $operationalRooms;
                $stats['available_rooms'] = $availableRooms;
                $stats['occupied_rooms'] = $occupiedRooms;
                $stats['cleaning_rooms'] = $cleaningRooms;
                $stats['maintenance_rooms'] = $maintenanceRooms;
                $stats['occupancy_rate'] = $operationalRooms > 0
                    ? round(($occupiedRooms / $operationalRooms) * 100, 1)
                    : 0.0;
            }

            if (Schema::hasTable('payments')) {
                $stats['monthly_revenue'] = (float) Payment::query()
                    ->where('status', Payment::STATUS_VERIFIED)
                    ->whereBetween('paid_at', [$monthStart, $monthEnd])
                    ->whereHas('reservation', fn ($q) => $q->where('status', '!=', Reservation::STATUS_CANCELLED))
                    ->sum('amount');

                $stats['pending_payments'] = Payment::query()
                    ->where('status', Payment::STATUS_PENDING)
                    ->count();

                $monthlyRevenueChart = [];
                for ($i = 5; $i >= 0; $i--) {
                    $period = $now->copy()->subMonths($i);
                    $revenue = (float) Payment::query()
                        ->where('status', Payment::STATUS_VERIFIED)
                        ->whereBetween('paid_at', [$period->copy()->startOfMonth(), $period->copy()->endOfMonth()])
                        ->whereHas('reservation', fn ($q) => $q->where('status', '!=', Reservation::STATUS_CANCELLED))
                        ->sum('amount');

                    $monthlyRevenueChart[] = [
                        'label' => $period->translatedFormat('M Y'),
                        'revenue' => $revenue,
                    ];
                }
            }

            if (Schema::hasTable('reservations')) {
                $stats['monthly_reservations'] = Reservation::query()
                    ->whereBetween('created_at', [$monthStart, $monthEnd])
                    ->count();

                $recentReservations = Reservation::query()
                    ->with(['roomType', 'room'])
                    ->latest()
                    ->limit(8)
                    ->get();
            }

            if (Schema::hasTable('users')) {
                $stats['total_customers'] = User::query()->where('role', User::ROLE_CUSTOMER)->count();
                $stats['total_staff'] = User::query()
                    ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_RECEPTIONIST])
                    ->count();
            }

            if (Schema::hasTable('room_types')) {
                $query = RoomType::query();

                if (Schema::hasTable('reservations')) {
                    $query->withCount([
                        'reservations' => fn ($q) => $q->where('status', '!=', Reservation::STATUS_CANCELLED),
                    ])->orderByDesc('reservations_count');
                } else {
                    $query->orderBy('base_price');
                }

                $popularRoomTypes = $query->limit(5)->get();
            }
        } catch (Throwable) {
            // Fall back to empty metrics if database tables are not yet ready.
        }

        return view('admin.dashboard', compact(
            'stats',
            'monthlyRevenueChart',
            'popularRoomTypes',
            'recentReservations',
        ));
    }
}
