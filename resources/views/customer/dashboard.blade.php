@extends('layouts.customer')

@section('title', 'Dashboard Tamu')
@section('page_title', 'Dashboard')

@section('content')
    @php
        $statusLabels = [
            'pending' => ['label' => 'Menunggu', 'class' => 'bg-neutral-100 text-neutral-700 border-neutral-300'],
            'waiting_verification' => ['label' => 'Verifikasi', 'class' => 'bg-amber-50 text-amber-800 border-amber-300'],
            'confirmed' => ['label' => 'Terkonfirmasi', 'class' => 'bg-sky-50 text-sky-800 border-sky-300'],
            'checked_in' => ['label' => 'Check-In', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-300'],
            'checked_out' => ['label' => 'Selesai', 'class' => 'bg-neutral-100 text-neutral-600 border-neutral-300'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'bg-rose-50 text-rose-700 border-rose-300'],
        ];

        $paymentLabels = [
            'unpaid' => ['label' => 'Belum Bayar', 'class' => 'text-rose-700'],
            'partial' => ['label' => 'DP / Parsial', 'class' => 'text-amber-700'],
            'paid' => ['label' => 'Lunas', 'class' => 'text-emerald-700'],
        ];
    @endphp

    {{-- Welcome Banner --}}
    <div class="mb-7 border-l-4 border-palatin bg-palatin-bg-elevated px-6 py-5 text-white flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-palatin">
                {{ config('app.name', 'Flips Hotel') }} &middot; Portal Tamu
            </p>
            <h2 class="mt-1 text-xl font-light tracking-wide text-white sm:text-2xl">
                Selamat datang, {{ auth()->user()->name }}
            </h2>
            <p class="mt-1 text-xs text-neutral-400">
                Pantau reservasi aktif, riwayat menginap, dan kelola data akun Anda dari satu tempat.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 text-xs">
            <a href="{{ route('customer.profile.edit') }}"
               class="border border-white/25 px-4 py-2.5 font-medium text-white transition hover:border-palatin hover:text-palatin">
                Edit Profile
            </a>
            <a href="{{ route('customer.bookings.create') }}"
               class="bg-palatin-button-light px-4 py-2.5 font-semibold tracking-wide text-white transition hover:bg-palatin-button-dark">
                + Buat Reservasi
            </a>
        </div>
    </div>

    {{-- Active Checked-In Stay Card --}}
    @if ($activeCheckedIn)
        @php
            $activeBalance = $activeCheckedIn->remainingBalance();
        @endphp
        <section class="mb-7 border border-emerald-300 bg-emerald-50/70 p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <span class="inline-block border border-emerald-400 bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wider text-emerald-900">
                        Sedang Menginap
                    </span>
                    <h3 class="mt-2 text-lg font-medium text-palatin-text-dark">
                        {{ $activeCheckedIn->roomType?->name ?? 'Kamar' }}
                        @if ($activeCheckedIn->room)
                            &mdash; Kamar No. {{ $activeCheckedIn->room->room_number }} (Lantai {{ $activeCheckedIn->room->floor }})
                        @endif
                    </h3>
                    <p class="mt-1 text-xs text-neutral-600">
                        Kode Booking: <span class="font-mono font-semibold text-palatin-text-dark">{{ $activeCheckedIn->booking_code }}</span>
                        &middot; Check-Out: <strong>{{ $activeCheckedIn->check_out_date?->format('d M Y') }}</strong>
                    </p>
                </div>

                <div class="sm:text-right">
                    <p class="text-xs text-neutral-600">Sisa Tagihan</p>
                    <p class="text-lg font-semibold {{ $activeBalance > 0 ? 'text-rose-700' : 'text-emerald-800' }}">
                        {{ $activeBalance > 0 ? 'Rp '.number_format($activeBalance, 0, ',', '.') : 'Lunas' }}
                    </p>
                    <a href="{{ route('customer.bookings.show', $activeCheckedIn) }}"
                       class="mt-2 inline-block text-xs font-semibold text-emerald-900 underline hover:text-emerald-700">
                        Lihat Detail Reservasi &rarr;
                    </a>
                </div>
            </div>
        </section>
    @endif

    {{-- 3 Summary KPI Cards --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
        <div class="border border-neutral-200 border-t-2 border-t-palatin bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Total Reservasi</p>
            <p class="mt-3 text-3xl font-semibold text-palatin-text-dark">{{ $stats['total_bookings'] }}</p>
            <p class="mt-1.5 text-xs text-neutral-500">Seluruh riwayat pemesanan Anda</p>
        </div>

        <div class="border border-neutral-200 border-t-2 border-t-emerald-600 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Reservasi Aktif</p>
            <p class="mt-3 text-3xl font-semibold text-palatin-text-dark">{{ $stats['active_bookings'] }}</p>
            <p class="mt-1.5 text-xs text-neutral-500">Menunggu, terkonfirmasi, atau check-in</p>
        </div>

        <div class="border border-neutral-200 border-t-2 border-t-amber-500 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Belum Lunas</p>
            <p class="mt-3 text-3xl font-semibold text-palatin-text-dark">{{ $stats['unpaid_bookings'] }}</p>
            <p class="mt-1.5 text-xs text-neutral-500">Reservasi aktif yang menunggu pelunasan</p>
        </div>
    </div>

    {{-- Recent Reservations --}}
    <section class="mt-7 border border-neutral-200 bg-white">
        <div class="flex items-center justify-between border-b border-neutral-200 px-6 py-4">
            <div>
                <h3 class="text-base font-medium text-palatin-text-dark">Reservasi Terbaru</h3>
                <p class="text-xs text-neutral-500">5 pemesanan terakhir pada akun Anda</p>
            </div>
            <a href="{{ route('customer.bookings.index') }}"
               class="text-xs font-semibold text-palatin-dark hover:underline">
                Lihat Semua &rarr;
            </a>
        </div>

        @if ($recentReservations->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                    <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-6 py-3.5">Kode Booking</th>
                            <th class="px-6 py-3.5">Tipe &amp; Kamar</th>
                            <th class="px-6 py-3.5">Jadwal Menginap</th>
                            <th class="px-6 py-3.5">Total</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5">Pembayaran</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($recentReservations as $reservation)
                            @php
                                $sMeta = $statusLabels[$reservation->status] ?? ['label' => ucfirst($reservation->status), 'class' => 'bg-neutral-100 text-neutral-700 border-neutral-300'];
                                $pMeta = $paymentLabels[$reservation->payment_status] ?? ['label' => ucfirst($reservation->payment_status), 'class' => 'text-neutral-600'];
                            @endphp
                            <tr class="hover:bg-palatin-bg-light/70">
                                <td class="whitespace-nowrap px-6 py-4 font-mono text-xs font-semibold">
                                    <a href="{{ route('customer.bookings.show', $reservation) }}"
                                       class="text-palatin-dark hover:underline">
                                        {{ $reservation->booking_code }}
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-palatin-text-dark">{{ $reservation->roomType?->name ?? '-' }}</p>
                                    <p class="text-xs text-neutral-500">
                                        {{ $reservation->room ? 'Kamar No. '.$reservation->room->room_number : 'Nomor kamar diberikan saat check-in' }}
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
                                    <span class="inline-block border px-2.5 py-0.5 text-xs font-medium {{ $sMeta['class'] }}">
                                        {{ $sMeta['label'] }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs font-semibold {{ $pMeta['class'] }}">
                                    {{ $pMeta['label'] }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <a href="{{ route('customer.bookings.show', $reservation) }}"
                                       class="text-xs font-semibold text-palatin-dark hover:underline">
                                        Detail &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-neutral-700">Anda belum memiliki reservasi</p>
                <p class="mt-1 text-xs text-neutral-500">
                    Mulai rencanakan pengalaman menginap Anda di {{ config('app.name', 'Flips Hotel') }}.
                </p>
                <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ route('customer.bookings.create') }}"
                       class="inline-block bg-palatin-button-light px-6 py-2.5 text-xs font-semibold uppercase tracking-wider text-white transition hover:bg-palatin-button-dark">
                        Buat Reservasi Sekarang
                    </a>
                    <a href="{{ route('home') }}#kamar"
                       class="inline-block border border-neutral-300 bg-white px-5 py-2.5 text-xs font-semibold uppercase tracking-wider text-neutral-700 transition hover:border-palatin hover:text-palatin-text-dark">
                        Lihat Pilihan Kamar
                    </a>
                </div>
            </div>
        @endif
    </section>
@endsection
