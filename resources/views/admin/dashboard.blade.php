@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('page_title', 'Dashboard')

@section('content')
    @php
        $maxRevenue = collect($monthlyRevenueChart)->max('revenue') ?: 0;
        $totalAllRooms = $stats['available_rooms'] + $stats['occupied_rooms'] + $stats['cleaning_rooms'] + $stats['maintenance_rooms'];

        $statusLabels = [
            'pending' => ['label' => 'Menunggu', 'class' => 'bg-neutral-100 text-neutral-700 border-neutral-300'],
            'waiting_verification' => ['label' => 'Verifikasi', 'class' => 'bg-amber-50 text-amber-800 border-amber-300'],
            'confirmed' => ['label' => 'Terkonfirmasi', 'class' => 'bg-sky-50 text-sky-800 border-sky-300'],
            'checked_in' => ['label' => 'Check-In', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-300'],
            'checked_out' => ['label' => 'Check-Out', 'class' => 'bg-neutral-100 text-neutral-600 border-neutral-300'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'bg-rose-50 text-rose-700 border-rose-300'],
        ];

        $paymentLabels = [
            'unpaid' => ['label' => 'Belum Bayar', 'class' => 'text-rose-700'],
            'partial' => ['label' => 'Parsial / DP', 'class' => 'text-amber-700'],
            'paid' => ['label' => 'Lunas', 'class' => 'text-emerald-700'],
        ];
    @endphp

    {{-- Executive Greeting Strip --}}
    <div class="mb-7 border-l-4 border-palatin bg-palatin-bg-elevated px-6 py-5 text-white flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-palatin">
                Ringkasan Operasional &middot; {{ now()->translatedFormat('F Y') }}
            </p>
            <h2 class="mt-1 text-xl font-light tracking-wide text-white sm:text-2xl">
                Selamat datang kembali, {{ auth()->user()->name }}
            </h2>
        </div>

        <div class="flex flex-wrap items-center gap-3 text-xs">
            <div class="border border-white/15 bg-white/[0.04] px-4 py-2.5">
                <span class="block text-neutral-400">Kamar Tersedia</span>
                <span class="mt-0.5 block text-base font-medium text-emerald-300">{{ $stats['available_rooms'] }} kamar</span>
            </div>
            <div class="border border-white/15 bg-white/[0.04] px-4 py-2.5">
                <span class="block text-neutral-400">Pembayaran Pending</span>
                <span class="mt-0.5 block text-base font-medium text-palatin">{{ $stats['pending_payments'] }} transaksi</span>
            </div>
        </div>
    </div>

    {{-- 4 Primary KPI Cards --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        {{-- Pendapatan Bulan Ini --}}
        <div class="border border-neutral-200 border-t-2 border-t-palatin bg-white p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Pendapatan Bulan Ini</p>
                <span class="text-palatin">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-palatin-text-dark">
                Rp {{ number_format($stats['monthly_revenue'], 0, ',', '.') }}
            </p>
            <p class="mt-1.5 text-xs text-neutral-500">
                Pembayaran terverifikasi bulan ini
            </p>
        </div>

        {{-- Tingkat Okupansi --}}
        <div class="border border-neutral-200 border-t-2 border-t-palatin-bg-elevated bg-white p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Tingkat Okupansi</p>
                <span class="text-neutral-500">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-palatin-text-dark">
                {{ number_format($stats['occupancy_rate'], 1) }}%
            </p>
            <div class="mt-2.5 h-1.5 w-full bg-neutral-100">
                <div class="h-full bg-palatin" style="width: {{ min(100, $stats['occupancy_rate']) }}%"></div>
            </div>
            <p class="mt-1.5 text-xs text-neutral-500">
                {{ $stats['occupied_rooms'] }} dari {{ $stats['total_rooms'] }} kamar operasional terisi
            </p>
        </div>

        {{-- Reservasi Bulan Ini --}}
        <div class="border border-neutral-200 border-t-2 border-t-palatin bg-white p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Reservasi Bulan Ini</p>
                <span class="text-palatin">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-palatin-text-dark">
                {{ number_format($stats['monthly_reservations']) }}
            </p>
            <p class="mt-1.5 text-xs text-neutral-500">
                Total pemesanan masuk periode ini
            </p>
        </div>

        {{-- Total Tamu Terdaftar --}}
        <div class="border border-neutral-200 border-t-2 border-t-palatin-bg-elevated bg-white p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Total Tamu</p>
                <span class="text-neutral-500">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-palatin-text-dark">
                {{ number_format($stats['total_customers']) }}
            </p>
            <p class="mt-1.5 text-xs text-neutral-500">
                Akun customer &middot; {{ $stats['total_staff'] }} staf aktif
            </p>
        </div>
    </div>

    {{-- Analytics Row --}}
    <div class="mt-7 grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Revenue 6-Month Bar Chart --}}
        <section class="border border-neutral-200 bg-white p-6 lg:col-span-8">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-100 pb-4">
                <div>
                    <h3 class="text-base font-medium text-palatin-text-dark">Pendapatan 6 Bulan Terakhir</h3>
                    <p class="text-xs text-neutral-500">Akumulasi pembayaran terverifikasi per bulan</p>
                </div>
                <span class="text-xs font-medium text-palatin-dark">
                    Total: Rp {{ number_format(collect($monthlyRevenueChart)->sum('revenue'), 0, ',', '.') }}
                </span>
            </div>

            <div class="mt-6 grid h-60 grid-cols-6 items-end gap-3 sm:gap-5 border-b border-neutral-200 pb-3 pt-6">
                @foreach ($monthlyRevenueChart as $point)
                    @php
                        $pct = $maxRevenue > 0 ? max(6, round(($point['revenue'] / $maxRevenue) * 100)) : 4;
                    @endphp
                    <div class="group flex h-full flex-col items-center justify-end gap-2">
                        <span class="text-[10px] font-medium text-neutral-500 opacity-90 transition group-hover:text-palatin-text-dark">
                            @if ($point['revenue'] > 0)
                                Rp {{ number_format($point['revenue'] / 1000000, 1, ',', '.') }}jt
                            @else
                                Rp 0
                            @endif
                        </span>
                        <div class="flex w-full max-w-[44px] flex-1 items-end bg-neutral-100">
                            <div
                                class="w-full transition-all duration-300 {{ $point['revenue'] > 0 ? 'bg-palatin group-hover:bg-palatin-bg-elevated' : 'bg-neutral-300' }}"
                                style="height: {{ $pct }}%"
                                title="{{ $point['label'] }}: Rp {{ number_format($point['revenue'], 0, ',', '.') }}"
                            ></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-2.5 grid grid-cols-6 gap-3 sm:gap-5 text-center text-[11px] font-medium text-neutral-500">
                @foreach ($monthlyRevenueChart as $point)
                    <span>{{ $point['label'] }}</span>
                @endforeach
            </div>
        </section>

        {{-- Room Status & Popular Room Types --}}
        <div class="space-y-6 lg:col-span-4">
            {{-- Status Kamar --}}
            <section class="border border-neutral-200 bg-white p-6">
                <h3 class="text-base font-medium text-palatin-text-dark">Status Kamar</h3>
                <p class="text-xs text-neutral-500">Kondisi unit kamar saat ini</p>

                @php
                    $roomBreakdown = [
                        ['label' => 'Tersedia', 'count' => $stats['available_rooms'], 'bar' => 'bg-emerald-600', 'dot' => 'bg-emerald-600'],
                        ['label' => 'Terisi', 'count' => $stats['occupied_rooms'], 'bar' => 'bg-palatin', 'dot' => 'bg-palatin'],
                        ['label' => 'Dibersihkan', 'count' => $stats['cleaning_rooms'], 'bar' => 'bg-amber-500', 'dot' => 'bg-amber-500'],
                        ['label' => 'Perawatan', 'count' => $stats['maintenance_rooms'], 'bar' => 'bg-rose-600', 'dot' => 'bg-rose-600'],
                    ];
                @endphp

                <div class="mt-5 space-y-3.5">
                    @foreach ($roomBreakdown as $row)
                        @php
                            $width = $totalAllRooms > 0 ? round(($row['count'] / $totalAllRooms) * 100) : 0;
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="inline-flex items-center gap-2 text-neutral-700">
                                    <span class="h-2 w-2 {{ $row['dot'] }}"></span>
                                    {{ $row['label'] }}
                                </span>
                                <span class="font-semibold text-palatin-text-dark">{{ $row['count'] }}</span>
                            </div>
                            <div class="mt-1.5 h-1.5 w-full bg-neutral-100">
                                <div class="h-full {{ $row['bar'] }}" style="width: {{ $width }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Tipe Kamar Populer --}}
            <section class="border border-neutral-200 bg-white p-6">
                <h3 class="text-base font-medium text-palatin-text-dark">Tipe Kamar Populer</h3>
                <p class="text-xs text-neutral-500">Berdasarkan jumlah reservasi aktif/selesai</p>

                @if ($popularRoomTypes->isNotEmpty())
                    <ul class="mt-4 divide-y divide-neutral-100">
                        @foreach ($popularRoomTypes as $type)
                            <li class="flex items-center justify-between py-2.5 text-sm">
                                <div>
                                    <p class="font-medium text-palatin-text-dark">{{ $type->name }}</p>
                                    <p class="text-xs text-neutral-500">Rp {{ number_format($type->base_price, 0, ',', '.') }} / malam</p>
                                </div>
                                <span class="border border-palatin/40 bg-palatin/10 px-2.5 py-0.5 text-xs font-semibold text-palatin-dark">
                                    {{ $type->reservations_count ?? 0 }}x
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-4 border border-dashed border-neutral-200 bg-palatin-bg-light p-4 text-center text-xs text-neutral-500">
                        Belum ada data tipe kamar di database.
                    </p>
                @endif
            </section>
        </div>
    </div>

    {{-- Recent Reservations Table --}}
    <section class="mt-7 border border-neutral-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-200 px-6 py-4">
            <div>
                <h3 class="text-base font-medium text-palatin-text-dark">Reservasi Terbaru</h3>
                <p class="text-xs text-neutral-500">8 transaksi pemesanan kamar terakhir</p>
            </div>
        </div>

        @if ($recentReservations->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                    <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-6 py-3.5">Kode Booking</th>
                            <th class="px-6 py-3.5">Tamu</th>
                            <th class="px-6 py-3.5">Kamar</th>
                            <th class="px-6 py-3.5">Jadwal Menginap</th>
                            <th class="px-6 py-3.5">Total</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5">Pembayaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 bg-white">
                        @foreach ($recentReservations as $reservation)
                            @php
                                $statusMeta = $statusLabels[$reservation->status] ?? ['label' => ucfirst($reservation->status), 'class' => 'bg-neutral-100 text-neutral-700 border-neutral-300'];
                                $payMeta = $paymentLabels[$reservation->payment_status] ?? ['label' => ucfirst($reservation->payment_status), 'class' => 'text-neutral-600'];
                            @endphp
                            <tr class="hover:bg-palatin-bg-light/70">
                                <td class="whitespace-nowrap px-6 py-4 font-mono text-xs font-semibold text-palatin-text-dark">
                                    {{ $reservation->booking_code }}
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-palatin-text-dark">{{ $reservation->customer_name }}</p>
                                    <p class="text-xs text-neutral-500">{{ $reservation->customer_email }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-palatin-text-dark">{{ $reservation->roomType?->name ?? '-' }}</p>
                                    <p class="text-xs text-neutral-500">
                                        {{ $reservation->room ? 'No. '.$reservation->room->room_number : 'Belum assign kamar' }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-neutral-600">
                                    {{ $reservation->check_in_date?->format('d M Y') }} &ndash; {{ $reservation->check_out_date?->format('d M Y') }}
                                    <span class="block text-neutral-400">{{ $reservation->total_nights }} malam</span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 font-medium text-palatin-text-dark">
                                    Rp {{ number_format($reservation->grand_total, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="inline-block border px-2.5 py-0.5 text-xs font-medium {{ $statusMeta['class'] }}">
                                        {{ $statusMeta['label'] }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs font-semibold {{ $payMeta['class'] }}">
                                    {{ $payMeta['label'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-neutral-700">Belum ada data reservasi</p>
                <p class="mt-1 text-xs text-neutral-500">
                    Data reservasi tamu akan muncul secara otomatis di tabel ini setelah pemesanan dibuat.
                </p>
            </div>
        @endif
    </section>
@endsection
