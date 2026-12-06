<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\ServiceOrder;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today()->toDateString();

        $todayCheckIns = new Collection();
        $todayCheckOuts = new Collection();
        $pendingPayments = new Collection();
        $activeRoomServices = new Collection();

        $stats = [
            'today_check_ins' => 0,
            'today_check_outs' => 0,
            'available_rooms' => 0,
            'occupied_rooms' => 0,
            'cleaning_rooms' => 0,
            'maintenance_rooms' => 0,
            'pending_payments' => 0,
            'active_room_services' => 0,
        ];

        try {
            if (Schema::hasTable('reservations')) {
                $todayCheckIns = Reservation::query()
                    ->with(['roomType', 'room'])
                    ->whereDate('check_in_date', $today)
                    ->whereIn('status', [
                        Reservation::STATUS_PENDING,
                        Reservation::STATUS_WAITING_VERIFICATION,
                        Reservation::STATUS_CONFIRMED,
                        Reservation::STATUS_CHECKED_IN,
                    ])
                    ->orderBy('status')
                    ->get();

                $todayCheckOuts = Reservation::query()
                    ->with(['roomType', 'room', 'payments'])
                    ->whereDate('check_out_date', $today)
                    ->where('status', Reservation::STATUS_CHECKED_IN)
                    ->orderBy('room_id')
                    ->get();

                $stats['today_check_ins'] = $todayCheckIns->count();
                $stats['today_check_outs'] = $todayCheckOuts->count();
            }

            if (Schema::hasTable('rooms')) {
                $stats['available_rooms'] = Room::query()->where('status', Room::STATUS_AVAILABLE)->count();
                $stats['occupied_rooms'] = Room::query()->where('status', Room::STATUS_OCCUPIED)->count();
                $stats['cleaning_rooms'] = Room::query()->where('status', Room::STATUS_CLEANING)->count();
                $stats['maintenance_rooms'] = Room::query()->where('status', Room::STATUS_MAINTENANCE)->count();
            }

            if (Schema::hasTable('payments')) {
                $stats['pending_payments'] = Payment::query()
                    ->where('status', Payment::STATUS_PENDING)
                    ->count();

                $pendingPayments = Payment::query()
                    ->with('reservation')
                    ->where('status', Payment::STATUS_PENDING)
                    ->latest()
                    ->limit(5)
                    ->get();
            }

            if (Schema::hasTable('service_orders')) {
                $activeServiceQuery = ServiceOrder::query()
                    ->where('order_type', ServiceOrder::TYPE_ROOM_SERVICE)
                    ->whereIn('status', [ServiceOrder::STATUS_PENDING, ServiceOrder::STATUS_IN_PROGRESS]);

                $stats['active_room_services'] = (clone $activeServiceQuery)->count();

                $activeRoomServices = $activeServiceQuery
                    ->with(['reservation.room', 'service'])
                    ->latest()
                    ->limit(5)
                    ->get();
            }
        } catch (Throwable) {
            // Fall back to empty data if tables are not yet ready.
        }

        return view('receptionist.dashboard', compact(
            'todayCheckIns',
            'todayCheckOuts',
            'pendingPayments',
            'activeRoomServices',
            'stats',
        ));
    }
}
