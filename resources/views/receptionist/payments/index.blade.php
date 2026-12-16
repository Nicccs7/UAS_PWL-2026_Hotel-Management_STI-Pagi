@extends('layouts.receptionist')

@section('title', 'Verifikasi Pembayaran')
@section('page_title', 'Manajemen Pembayaran')

@section('content')
    @php
        $statusMeta = [
            'pending' => ['label' => 'Menunggu', 'class' => 'border-amber-300 bg-amber-50 text-amber-800'],
            'verified' => ['label' => 'Terverifikasi', 'class' => 'border-emerald-300 bg-emerald-50 text-emerald-800'],
            'rejected' => ['label' => 'Ditolak', 'class' => 'border-rose-300 bg-rose-50 text-rose-700'],
        ];
        $methodLabels = [
            'bank_transfer' => 'Transfer Bank',
            'cash' => 'Tunai',
            'qris' => 'QRIS',
        ];
        $typeLabels = [
            'dp' => 'DP',
            'full' => 'Full',
            'settlement' => 'Pelunasan',
        ];
    @endphp

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Front Office</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Verifikasi &amp; Riwayat Pembayaran</h2>
        </div>

        @if ($pendingCount > 0)
            <a href="{{ route('receptionist.payments.index', ['status' => 'pending']) }}"
               class="inline-flex items-center gap-2 border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-semibold text-amber-900">
                <span>{{ $pendingCount }} pembayaran menunggu verifikasi</span>
            </a>
        @endif
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('receptionist.payments.index') }}" class="mb-6 grid grid-cols-1 gap-3 border border-neutral-200 bg-white p-4 sm:grid-cols-12">
        <div class="sm:col-span-5">
            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari kode bayar, kode booking, nama tamu..."
                class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm text-palatin-text-dark placeholder:text-neutral-400 focus:border-palatin focus:bg-white focus:outline-none"
            >
        </div>
        <div class="sm:col-span-2">
            <select name="status" class="w-full border border-neutral-300 bg-palatin-bg-light px-3 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                <option value="">Semua Status</option>
                @foreach ($statusMeta as $key => $meta)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $meta['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3">
            <select name="method" class="w-full border border-neutral-300 bg-palatin-bg-light px-3 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                <option value="">Semua Metode</option>
                @foreach ($methodLabels as $key => $label)
                    <option value="{{ $key }}" @selected(request('method') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2 sm:col-span-2">
            <button type="submit" class="flex-1 bg-palatin-bg-elevated px-4 py-2 text-sm font-medium text-white transition hover:bg-palatin-button-light">
                Filter
            </button>
            @if (request()->hasAny(['search', 'status', 'method']))
                <a href="{{ route('receptionist.payments.index') }}" class="border border-neutral-300 px-3 py-2 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Table --}}
    <div class="border border-neutral-200 bg-white">
        @if ($payments->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                    <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-6 py-3.5">Kode &amp; Waktu</th>
                            <th class="px-6 py-3.5">Reservasi / Tamu</th>
                            <th class="px-6 py-3.5">Metode &amp; Tipe</th>
                            <th class="px-6 py-3.5">Nominal</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($payments as $payment)
                            @php
                                $meta = $statusMeta[$payment->status] ?? ['label' => ucfirst($payment->status), 'class' => 'border-neutral-300 bg-neutral-100 text-neutral-700'];
                            @endphp
                            <tr class="hover:bg-palatin-bg-light/70">
                                <td class="whitespace-nowrap px-6 py-4">
                                    <p class="font-mono text-xs font-semibold text-palatin-text-dark">{{ $payment->payment_code }}</p>
                                    <p class="text-xs text-neutral-400">{{ $payment->paid_at?->format('d M Y, H:i') }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    @if ($payment->reservation)
                                        <a href="{{ route('receptionist.reservations.show', $payment->reservation) }}"
                                           class="font-mono text-xs font-semibold text-palatin-dark hover:underline">
                                            {{ $payment->reservation->booking_code }}
                                        </a>
                                        <p class="font-medium text-palatin-text-dark">{{ $payment->reservation->customer_name }}</p>
                                    @else
                                        <span class="text-neutral-400">-</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs">
                                    <p class="font-medium text-palatin-text-dark">{{ $methodLabels[$payment->payment_method] ?? $payment->payment_method }}</p>
                                    <p class="text-neutral-500">{{ $typeLabels[$payment->payment_type] ?? strtoupper($payment->payment_type) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 font-semibold text-palatin-text-dark">
                                    Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="inline-block border px-2.5 py-0.5 text-xs font-medium {{ $meta['class'] }}">
                                        {{ $meta['label'] }}
                                    </span>
                                    @if ($payment->verifier)
                                        <p class="mt-0.5 text-[11px] text-neutral-400">Oleh {{ $payment->verifier->name }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if ($payment->proofImageUrl())
                                            <a href="{{ $payment->proofImageUrl() }}" target="_blank"
                                               class="border border-neutral-300 px-2.5 py-1.5 text-xs text-neutral-700 hover:border-palatin">
                                                Lihat Bukti
                                            </a>
                                        @endif

                                        @if ($payment->status === 'pending')
                                            <form method="POST" action="{{ route('receptionist.payments.verify', $payment) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-emerald-700">
                                                    Verifikasi
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('receptionist.payments.reject', $payment) }}"
                                                  onsubmit="return confirm('Tolak pembayaran {{ addslashes($payment->payment_code) }}?');">
                                                @csrf
                                                <button type="submit"
                                                        class="border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-600 hover:text-white">
                                                    Tolak
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($payments->hasPages())
                <div class="border-t border-neutral-200 px-6 py-4">
                    {{ $payments->links() }}
                </div>
            @endif
        @else
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-neutral-700">Belum ada transaksi pembayaran</p>
                <p class="mt-1 text-xs text-neutral-500">Bukti transfer dari tamu maupun pembayaran tunai front office akan tampil di sini.</p>
            </div>
        @endif
    </div>
@endsection
