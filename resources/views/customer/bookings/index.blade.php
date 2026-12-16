@extends('layouts.customer')

@section('title', 'Reservasi Saya')
@section('page_title', 'Reservasi Saya')

@section('content')
    @php
        $statusLabels = [
            'pending' => ['label' => 'Menunggu Pembayaran', 'class' => 'bg-neutral-100 text-neutral-700 border-neutral-300'],
            'waiting_verification' => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-amber-50 text-amber-800 border-amber-300'],
            'confirmed' => ['label' => 'Terkonfirmasi', 'class' => 'bg-sky-50 text-sky-800 border-sky-300'],
            'checked_in' => ['label' => 'Sedang Check-In', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-300'],
            'checked_out' => ['label' => 'Selesai', 'class' => 'bg-neutral-100 text-neutral-600 border-neutral-300'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'bg-rose-50 text-rose-700 border-rose-300'],
        ];

        $paymentLabels = [
            'unpaid' => ['label' => 'Belum Bayar', 'class' => 'text-rose-700'],
            'partial' => ['label' => 'DP / Parsial', 'class' => 'text-amber-700'],
            'paid' => ['label' => 'Lunas', 'class' => 'text-emerald-700'],
        ];
    @endphp

    {{-- Header --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Portal Tamu</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Daftar Reservasi Anda</h2>
            <p class="mt-1 text-xs text-neutral-500">
                Pantau status pemesanan, unggah bukti pembayaran, dan kelola jadwal menginap Anda.
            </p>
        </div>
        <a href="{{ route('customer.bookings.create') }}"
           class="inline-flex items-center justify-center gap-2 bg-palatin-button-light px-5 py-2.5 text-sm font-medium tracking-wide text-white transition hover:bg-palatin-button-dark">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Buat Reservasi Baru</span>
        </a>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('customer.bookings.index') }}"
          class="mb-6 grid grid-cols-1 gap-3 border border-neutral-200 bg-white p-4 sm:grid-cols-12">
        <div class="sm:col-span-5">
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Cari kode booking atau tipe kamar..."
                   class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm focus:border-palatin focus:bg-white focus:outline-none">
        </div>
        <div class="sm:col-span-3">
            <select name="status"
                    class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm focus:border-palatin focus:bg-white focus:outline-none">
                <option value="">Semua Status</option>
                @foreach ($statusLabels as $value => $meta)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $meta['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <select name="payment_status"
                    class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm focus:border-palatin focus:bg-white focus:outline-none">
                <option value="">Pembayaran</option>
                @foreach ($paymentLabels as $value => $meta)
                    <option value="{{ $value }}" @selected(request('payment_status') === $value)>{{ $meta['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2 sm:col-span-2">
            <button type="submit"
                    class="flex-1 bg-palatin-bg-elevated px-3.5 py-2 text-sm font-medium text-white transition hover:bg-palatin-button-light">
                Filter
            </button>
            @if (request()->hasAny(['search', 'status', 'payment_status']))
                <a href="{{ route('customer.bookings.index') }}"
                   class="border border-neutral-300 px-3 py-2 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Reservations Table --}}
    <section class="border border-neutral-200 bg-white">
        @if ($reservations->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                    <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-6 py-3.5">Kode Booking</th>
                            <th class="px-6 py-3.5">Tipe &amp; Kamar</th>
                            <th class="px-6 py-3.5">Jadwal Menginap</th>
                            <th class="px-6 py-3.5">Tagihan</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($reservations as $reservation)
                            @php
                                $sMeta = $statusLabels[$reservation->status] ?? ['label' => ucfirst($reservation->status), 'class' => 'bg-neutral-100 text-neutral-700 border-neutral-300'];
                                $pMeta = $paymentLabels[$reservation->payment_status] ?? ['label' => ucfirst($reservation->payment_status), 'class' => 'text-neutral-600'];
                                $remaining = $reservation->remainingBalance();
                            @endphp
                            <tr class="hover:bg-palatin-bg-light/70">
                                <td class="whitespace-nowrap px-6 py-4">
                                    <a href="{{ route('customer.bookings.show', $reservation) }}"
                                       class="font-mono text-xs font-semibold text-palatin-dark hover:underline">
                                        {{ $reservation->booking_code }}
                                    </a>
                                    <p class="mt-0.5 text-[11px] text-neutral-400">
                                        {{ $reservation->created_at?->format('d M Y, H:i') }}
                                    </p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-palatin-text-dark">{{ $reservation->roomType?->name ?? '-' }}</p>
                                    <p class="text-xs text-neutral-500">
                                        {{ $reservation->room ? 'Kamar No. '.$reservation->room->room_number : 'Nomor kamar diberikan saat check-in' }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-neutral-600">
                                    {{ $reservation->check_in_date?->format('d M Y') }} &ndash; {{ $reservation->check_out_date?->format('d M Y') }}
                                    <span class="block text-neutral-400">
                                        {{ $reservation->total_nights }} malam &middot; {{ $reservation->total_guests }} tamu
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <p class="font-medium text-palatin-text-dark">
                                        Rp {{ number_format($reservation->grand_total, 0, ',', '.') }}
                                    </p>
                                    <p class="text-xs font-semibold {{ $pMeta['class'] }}">
                                        {{ $pMeta['label'] }}
                                        @if ($remaining > 0 && ! in_array($reservation->status, ['cancelled', 'checked_out'], true))
                                            <span class="font-normal text-neutral-500">
                                                (Sisa Rp {{ number_format($remaining, 0, ',', '.') }})
                                            </span>
                                        @endif
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="inline-block border px-2.5 py-0.5 text-xs font-medium {{ $sMeta['class'] }}">
                                        {{ $sMeta['label'] }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <a href="{{ route('customer.bookings.show', $reservation) }}"
                                       class="inline-block border border-palatin/50 bg-palatin/10 px-3.5 py-1.5 text-xs font-semibold text-palatin-dark transition hover:bg-palatin hover:text-white">
                                        @if ($remaining > 0 && in_array($reservation->status, ['pending', 'waiting_verification', 'confirmed', 'checked_in'], true))
                                            Detail &amp; Bayar
                                        @else
                                            Lihat Detail
                                        @endif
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
            <div class="px-6 py-14 text-center">
                <p class="text-sm font-medium text-neutral-700">
                    @if (request()->hasAny(['search', 'status', 'payment_status']))
                        Tidak ada reservasi yang cocok dengan filter Anda
                    @else
                        Anda belum memiliki reservasi
                    @endif
                </p>
                <p class="mt-1 text-xs text-neutral-500">
                    @if (request()->hasAny(['search', 'status', 'payment_status']))
                        Coba ubah kata kunci atau reset filter untuk melihat semua reservasi.
                    @else
                        Pesan kamar pilihan Anda secara online dengan proses cepat dan transparan.
                    @endif
                </p>
                <div class="mt-5">
                    @if (request()->hasAny(['search', 'status', 'payment_status']))
                        <a href="{{ route('customer.bookings.index') }}"
                           class="inline-block border border-neutral-300 bg-white px-5 py-2.5 text-xs font-semibold uppercase tracking-wider text-neutral-700 transition hover:border-palatin hover:text-palatin-text-dark">
                            Reset Filter
                        </a>
                    @else
                        <a href="{{ route('customer.bookings.create') }}"
                           class="inline-block bg-palatin-button-light px-6 py-2.5 text-xs font-semibold uppercase tracking-wider text-white transition hover:bg-palatin-button-dark">
                            Buat Reservasi Pertama
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </section>
@endsection
