<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\RoomType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class HomeController extends Controller
{
    public function index(): View
    {
        $featuredRoomTypes = collect();
        $facilities = collect();

        try {
            if (Schema::hasTable('room_types')) {
                $featuredRoomTypes = RoomType::query()
                    ->with('facilities')
                    ->where('is_active', true)
                    ->orderBy('base_price')
                    ->limit(6)
                    ->get();
            }

            if (Schema::hasTable('facilities')) {
                $facilities = Facility::query()
                    ->orderBy('name')
                    ->get();
            }
        } catch (Throwable) {
            $featuredRoomTypes = new Collection();
            $facilities = new Collection();
        }

        return view('home', compact('featuredRoomTypes', 'facilities'));
    }
}
