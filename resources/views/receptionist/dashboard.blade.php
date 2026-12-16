@extends('layouts.receptionist')

@section('title', 'Dashboard Resepsionis')
@section('page_title', 'Dashboard Front Office')

@section('content')
    @php
        $statusLabels = [
            'pending' => ['label' => 'Menunggu', 'class' => 'bg-neutral-100 text-neutral-700 border-neutral-300'],
            'waiting_verification' => ['label' => 'Verifikasi', 'class' => 'bg-amber-50 text-amber-800 border-amber-300'],
            'confirmed' => ['label' => 'Terkonfirmasi', 'class' => 'bg-sky-50 text-sky-800 border-sky-300'],
            'checked_in' => ['label' => 'Check-In', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-300'],
            'checked_out' => ['label' => 'Check-Out', 'class' => 'bg-neutral-100 text-neutral-600 border-neutral-300'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'bg-rose-50 text-rose-700 border-rose-300'],
        ];

        $paymentMethodLabels = [
            'bank_transfer' => 'Transfer Bank',
            'cash' => 'Tunai',
            'qris' => 'QRIS',
        ];

        $serviceStatusLabels = [
            'pending' => ['label' => 'Menunggu', 'class' => 'border-amber-300 bg-amber-50 text-amber-800'],
            'in_progress' => ['label' => 'Diproses', 'class' => 'border-sky-300 bg-sky-50 text-sky-800'],
        ];
    @endphp

    {{-- Front Office Greeting Strip --}}
    <div class="mb-7 border-l-4 border-palatin bg-palatin-bg-elevated px-6 py-5 text-white flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-palatin">
                Operasional Front Office &middot; {{ now()->translatedFormat('d F Y') }}
            </p>
            <h2 class="mt-1 text-xl font-light tracking-wide text-white sm:text-2xl">
                Selamat bertugas, {{ auth()->user()->name }}
            </h2>
        </div>

        <div class="flex flex-wrap items-center gap-3 text-xs">
            <div class="border border-white/15 bg-white/[0.04] px-4 py-2.5">
                <span class="block text-neutral-400">Check-In Hari Ini</span>
                <span class="mt-0.5 block text-base font-medium text-emerald-300">{{ $stats['today_check_ins'] }} tamu</span>
            </div>
            <div class="border border-white/15 bg-white/[0.04] px-4 py-2.5">
                <span class="block text-neutral-400">Check-Out Hari Ini</span>
                <span class="mt-0.5 block text-base font-medium text-palatin">{{ $stats['today_check_outs'] }} kamar</span>
            </div>
            <a href="{{ route('receptionist.reservations.create') }}"
               class="bg-palatin-button-light px-4 py-3 text-xs font-semibold uppercase tracking-wider text-white transition hover:bg-palatin-button-dark">
                + Walk-In
            </a>
        </div>
    </div>

    {{-- 4 Operational KPI Cards --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        {{-- Kamar Tersedia --}}
        <div class="border border-neutral-200 border-t-2 border-t-emerald-600 bg-white p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Kamar Tersedia</p>
                <span class="text-emerald-600">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-palatin-text-dark">{{ $stats['available_rooms'] }}</p>
            <p class="mt-1.5 text-xs text-neutral-500">
                Siap ditempati &middot; {{ $stats['cleaning_rooms'] }} dibersihkan
            </p>
        </div>

        {{-- Kamar Terisi --}}
        <div class="border border-neutral-200 border-t-2 border-t-palatin bg-white p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Kamar Terisi</p>
                <span class="text-palatin">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-palatin-text-dark">{{ $stats['occupied_rooms'] }}</p>
            <p class="mt-1.5 text-xs text-neutral-500">
                Sedang digunakan tamu &middot; {{ $stats['maintenance_rooms'] }} perawatan
            </p>
        </div>

        {{-- Pembayaran Pending --}}
        <div class="border border-neutral-200 border-t-2 border-t-amber-500 bg-white p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Verifikasi Bayar</p>
                <span class="text-amber-600">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-palatin-text-dark">{{ $stats['pending_payments'] }}</p>
            <p class="mt-1.5 text-xs text-neutral-500">
                Transaksi menunggu konfirmasi
            </p>
        </div>

        {{-- Room Service Aktif --}}
        <div class="border border-neutral-200 border-t-2 border-t-palatin-bg-elevated bg-white p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Room Service Aktif</p>
                <span class="text-neutral-600">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-semibold text-palatin-text-dark">{{ $stats['active_room_services'] }}</p>
            <p class="mt-1.5 text-xs text-neutral-500">
                Pesanan menunggu / sedang diproses
            </p>
        </div>
    </div>

    {{-- Today's Check-In & Check-Out Schedules --}}
    <div class="mt-7 grid grid-cols-1 gap-6 xl:grid-cols-2">
        {{-- Jadwal Check-In Hari Ini --}}
        <section class="border border-neutral-200 bg-white">
            <div class="flex items-center justify-between border-b border-neutral-200 px-6 py-4">
                <div>
                    <h3 class="text-base font-medium text-palatin-text-dark">Jadwal Check-In Hari Ini</h3>
                    <p class="text-xs text-neutral-500">Tamu yang dijadwalkan tiba hari ini</p>
                </div>
                <span class="border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                    {{ $todayCheckIns->count() }}
                </span>
            </div>

            @if ($todayCheckIns->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                        <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                            <tr>
                                <th class="px-5 py-3">Booking / Tamu</th>
                                <th class="px-5 py-3">Kamar</th>
                                <th class="px-5 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            @foreach ($todayCheckIns as $res)
                                @php
                                    $meta = $statusLabels[$res->status] ?? ['label' => ucfirst($res->status), 'class' => 'bg-neutral-100 text-neutral-700 border-neutral-300'];
                                @endphp
                                <tr class="hover:bg-palatin-bg-light/70">
                                    <td class="px-5 py-3.5">
                                        <a href="{{ route('receptionist.reservations.show', $res) }}" class="font-mono text-xs font-semibold text-palatin-dark hover:underline">{{ $res->booking_code }}</a>
                                        <p class="font-medium text-palatin-text-dark">{{ $res->customer_name }}</p>
                                        <p class="text-xs text-neutral-500">{{ $res->customer_phone }}</p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <p class="text-palatin-text-dark">{{ $res->roomType?->name ?? '-' }}</p>
                                        <p class="text-xs text-neutral-500">
                                            {{ $res->room ? 'No. '.$res->room->room_number : 'Belum assign kamar' }} &middot; {{ $res->total_nights }} mlm
                                        </p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5">
                                        <span class="inline-block border px-2.5 py-0.5 text-xs font-medium {{ $meta['class'] }}">
                                            {{ $meta['label'] }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-10 text-center">
                    <p class="text-sm font-medium text-neutral-700">Tidak ada jadwal check-in hari ini</p>
                    <p class="mt-1 text-xs text-neutral-500">Reservasi dengan tanggal masuk hari ini akan tampil di sini.</p>
                </div>
            @endif
        </section>

        {{-- Jadwal Check-Out Hari Ini --}}
        <section class="border border-neutral-200 bg-white">
            <div class="flex items-center justify-between border-b border-neutral-200 px-6 py-4">
                <div>
                    <h3 class="text-base font-medium text-palatin-text-dark">Jadwal Check-Out Hari Ini</h3>
                    <p class="text-xs text-neutral-500">Tamu aktif yang dijadwalkan keluar hari ini</p>
                </div>
                <span class="border border-palatin/50 bg-palatin/15 px-2.5 py-0.5 text-xs font-semibold text-palatin-dark">
                    {{ $todayCheckOuts->count() }}
                </span>
            </div>

            @if ($todayCheckOuts->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                        <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                            <tr>
                                <th class="px-5 py-3">Booking / Tamu</th>
                                <th class="px-5 py-3">Kamar</th>
                                <th class="px-5 py-3 text-right">Sisa Tagihan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100">
                            @foreach ($todayCheckOuts as $res)
                                @php
                                    $balance = $res->remainingBalance();
                                @endphp
                                <tr class="hover:bg-palatin-bg-light/70">
                                    <td class="px-5 py-3.5">
                                        <a href="{{ route('receptionist.reservations.show', $res) }}" class="font-mono text-xs font-semibold text-palatin-dark hover:underline">{{ $res->booking_code }}</a>
                                        <p class="font-medium text-palatin-text-dark">{{ $res->customer_name }}</p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-medium text-palatin-text-dark">{{ $res->room ? 'Kamar '.$res->room->room_number : '-' }}</p>
                                        <p class="text-xs text-neutral-500">{{ $res->roomType?->name ?? '-' }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                        @if ($balance <= 0)
                                            <span class="inline-block border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                                Lunas
                                            </span>
                                        @else
                                            <p class="font-semibold text-rose-700">Rp {{ number_format($balance, 0, ',', '.') }}</p>
                                            <p class="text-[11px] text-neutral-500">Perlu pelunasan</p>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-10 text-center">
                    <p class="text-sm font-medium text-neutral-700">Tidak ada jadwal check-out hari ini</p>
                    <p class="mt-1 text-xs text-neutral-500">Tamu yang sedang check-in dengan tanggal keluar hari ini akan tampil di sini.</p>
                </div>
            @endif
        </section>
    </div>

    {{-- Pending Payments & Active Room Services --}}
    <div class="mt-7 grid grid-cols-1 gap-6 xl:grid-cols-2">
        {{-- Antrian Verifikasi Pembayaran --}}
        <section class="border border-neutral-200 bg-white">
            <div class="flex items-center justify-between border-b border-neutral-200 px-6 py-4">
                <div>
                    <h3 class="text-base font-medium text-palatin-text-dark">Pembayaran Menunggu Verifikasi</h3>
                    <p class="text-xs text-neutral-500">5 transaksi terbaru yang perlu diperiksa</p>
                </div>
            </div>

            @if ($pendingPayments->isNotEmpty())
                <ul class="divide-y divide-neutral-100">
                    @foreach ($pendingPayments as $payment)
                        <li class="flex items-center justify-between gap-4 px-6 py-3.5 text-sm hover:bg-palatin-bg-light/70">
                            <div>
                                <p class="font-mono text-xs font-semibold text-palatin-text-dark">{{ $payment->payment_code }}</p>
                                <p class="text-xs text-neutral-600">
                                    {{ $payment->reservation?->customer_name ?? '-' }}
                                    &middot;
                                    {{ $paymentMethodLabels[$payment->payment_method] ?? ucfirst($payment->payment_method) }}
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold text-palatin-text-dark">Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
                                <span class="text-[11px] text-amber-700">Menunggu verifikasi</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="px-6 py-10 text-center">
                    <p class="text-sm font-medium text-neutral-700">Semua pembayaran sudah terverifikasi</p>
                    <p class="mt-1 text-xs text-neutral-500">Tidak ada antrian bukti pembayaran pending saat ini.</p>
                </div>
            @endif
        </section>

        {{-- Pesanan Room Service Aktif --}}
        <section class="border border-neutral-200 bg-white">
            <div class="flex items-center justify-between border-b border-neutral-200 px-6 py-4">
                <div>
                    <h3 class="text-base font-medium text-palatin-text-dark">Pesanan Room Service Aktif</h3>
                    <p class="text-xs text-neutral-500">Permintaan layanan dari kamar tamu yang sedang menginap</p>
                </div>
            </div>

            @if ($activeRoomServices->isNotEmpty())
                <ul class="divide-y divide-neutral-100">
                    @foreach ($activeRoomServices as $order)
                        @php
                            $sMeta = $serviceStatusLabels[$order->status] ?? ['label' => ucfirst($order->status), 'class' => 'border-neutral-300 bg-neutral-100 text-neutral-700'];
                        @endphp
                        <li class="flex items-center justify-between gap-4 px-6 py-3.5 text-sm hover:bg-palatin-bg-light/70">
                            <div>
                                <p class="font-medium text-palatin-text-dark">
                                    {{ $order->service?->name ?? 'Layanan' }}
                                    <span class="text-xs font-normal text-neutral-500">&times; {{ $order->quantity }}</span>
                                </p>
                                <p class="text-xs text-neutral-500">
                                    Kamar {{ $order->reservation?->room?->room_number ?? '-' }}
                                    @if ($order->notes)
                                        &middot; {{ $order->notes }}
                                    @endif
                                </p>
                            </div>
                            <span class="whitespace-nowrap border px-2.5 py-0.5 text-xs font-medium {{ $sMeta['class'] }}">
                                {{ $sMeta['label'] }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="px-6 py-10 text-center">
                    <p class="text-sm font-medium text-neutral-700">Tidak ada pesanan room service aktif</p>
                    <p class="mt-1 text-xs text-neutral-500">Pesanan layanan kamar baru akan muncul otomatis di sini.</p>
                </div>
            @endif
        </section>
    </div>
@endsection
