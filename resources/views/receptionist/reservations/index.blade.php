@extends('layouts.receptionist')

@section('title', 'Daftar Reservasi')
@section('page_title', 'Manajemen Reservasi')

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

        $paymentLabels = [
            'unpaid' => ['label' => 'Belum Bayar', 'class' => 'text-rose-700'],
            'partial' => ['label' => 'Parsial / DP', 'class' => 'text-amber-700'],
            'paid' => ['label' => 'Lunas', 'class' => 'text-emerald-700'],
        ];
    @endphp

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Front Office</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Daftar Reservasi</h2>
        </div>

        <a href="{{ route('receptionist.reservations.create') }}"
           class="inline-flex items-center justify-center gap-2 bg-palatin-button-light px-5 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
            </svg>
            <span>Booking Walk-In</span>
        </a>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('receptionist.reservations.index') }}" class="mb-6 grid grid-cols-1 gap-3 border border-neutral-200 bg-white p-4 sm:grid-cols-12">
        <div class="sm:col-span-4">
            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari kode booking, nama, telepon..."
                class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm text-palatin-text-dark placeholder:text-neutral-400 focus:border-palatin focus:bg-white focus:outline-none"
            >
        </div>
        <div class="sm:col-span-2">
            <select name="status" class="w-full border border-neutral-300 bg-palatin-bg-light px-3 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                <option value="">Semua Status</option>
                @foreach ($statusLabels as $key => $meta)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $meta['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <select name="payment_status" class="w-full border border-neutral-300 bg-palatin-bg-light px-3 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                <option value="">Pembayaran</option>
                @foreach ($paymentLabels as $key => $meta)
                    <option value="{{ $key }}" @selected(request('payment_status') === $key)>{{ $meta['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <input
                type="date"
                name="date"
                value="{{ request('date') }}"
                class="w-full border border-neutral-300 bg-palatin-bg-light px-3 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none"
            >
        </div>
        <div class="flex items-center gap-2 sm:col-span-2">
            <button type="submit" class="flex-1 bg-palatin-bg-elevated px-4 py-2 text-sm font-medium text-white transition hover:bg-palatin-button-light">
                Filter
            </button>
            @if (request()->hasAny(['search', 'status', 'payment_status', 'date']))
                <a href="{{ route('receptionist.reservations.index') }}" class="border border-neutral-300 px-3 py-2 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Table --}}
    <div class="border border-neutral-200 bg-white">
        @if ($reservations->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                    <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-6 py-3.5">Kode Booking</th>
                            <th class="px-6 py-3.5">Tamu</th>
                            <th class="px-6 py-3.5">Kamar</th>
                            <th class="px-6 py-3.5">Jadwal</th>
                            <th class="px-6 py-3.5">Total / Sisa</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($reservations as $reservation)
                            @php
                                $sMeta = $statusLabels[$reservation->status] ?? ['label' => ucfirst($reservation->status), 'class' => 'bg-neutral-100 text-neutral-700 border-neutral-300'];
                                $pMeta = $paymentLabels[$reservation->payment_status] ?? ['label' => ucfirst($reservation->payment_status), 'class' => 'text-neutral-600'];
                                $balance = $reservation->remainingBalance();
                            @endphp
                            <tr class="hover:bg-palatin-bg-light/70">
                                <td class="whitespace-nowrap px-6 py-4 font-mono text-xs font-semibold text-palatin-text-dark">
                                    {{ $reservation->booking_code }}
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-palatin-text-dark">{{ $reservation->customer_name }}</p>
                                    <p class="text-xs text-neutral-500">{{ $reservation->customer_phone }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-palatin-text-dark">{{ $reservation->roomType?->name ?? '-' }}</p>
                                    <p class="text-xs text-neutral-500">
                                        {{ $reservation->room ? 'No. '.$reservation->room->room_number : 'Belum assign' }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-neutral-600">
                                    {{ $reservation->check_in_date?->format('d M Y') }} &ndash; {{ $reservation->check_out_date?->format('d M Y') }}
                                    <span class="block text-neutral-400">{{ $reservation->total_nights }} malam &middot; {{ $reservation->total_guests }} tamu</span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <p class="font-medium text-palatin-text-dark">Rp {{ number_format($reservation->grand_total, 0, ',', '.') }}</p>
                                    <p class="text-xs font-medium {{ $pMeta['class'] }}">
                                        {{ $pMeta['label'] }}
                                        @if ($balance > 0 && $reservation->status !== 'cancelled')
                                            (Sisa Rp {{ number_format($balance, 0, ',', '.') }})
                                        @endif
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="inline-block border px-2.5 py-0.5 text-xs font-medium {{ $sMeta['class'] }}">
                                        {{ $sMeta['label'] }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <a href="{{ route('receptionist.reservations.show', $reservation) }}"
                                       class="border border-neutral-300 px-3.5 py-1.5 text-xs font-medium text-palatin-text-dark transition hover:border-palatin hover:bg-palatin-button-light hover:text-white">
                                        Kelola
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($reservations->hasPages())
                <div class="border-t border-neutral-200 px-6 py-4">
                    {{ $reservations->links() }}
                </div>
            @endif
        @else
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-neutral-700">Belum ada data reservasi</p>
                <p class="mt-1 text-xs text-neutral-500">Klik tombol <strong>Booking Walk-In</strong> untuk mencatat tamu yang datang langsung.</p>
            </div>
        @endif
    </div>
@endsection
