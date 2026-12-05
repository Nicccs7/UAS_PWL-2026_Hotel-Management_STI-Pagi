<?php

namespace App\Http\Controllers\Receptionist;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\ServiceOrder;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today()->toDateString();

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

        $stats = [
            'today_check_ins' => $todayCheckIns->count(),
            'today_check_outs' => $todayCheckOuts->count(),
            'available_rooms' => Room::query()->where('status', Room::STATUS_AVAILABLE)->count(),
            'occupied_rooms' => Room::query()->where('status', Room::STATUS_OCCUPIED)->count(),
            'cleaning_rooms' => Room::query()->where('status', Room::STATUS_CLEANING)->count(),
            'pending_payments' => Payment::query()->where('status', Payment::STATUS_PENDING)->count(),
            'active_room_services' => ServiceOrder::query()
                ->where('order_type', ServiceOrder::TYPE_ROOM_SERVICE)
                ->whereIn('status', [ServiceOrder::STATUS_PENDING, ServiceOrder::STATUS_IN_PROGRESS])
                ->count(),
        ];

        return view('receptionist.dashboard', compact('todayCheckIns', 'todayCheckOuts', 'stats'));
    }
}
