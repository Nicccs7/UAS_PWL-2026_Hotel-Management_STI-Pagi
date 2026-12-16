@extends('layouts.receptionist')

@section('title', 'Detail Reservasi '.$reservation->booking_code)
@section('page_title', 'Detail Reservasi')

@section('content')
    @php
        $statusLabels = [
            'pending' => ['label' => 'Menunggu', 'class' => 'bg-neutral-100 text-neutral-700 border-neutral-300'],
            'waiting_verification' => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-amber-50 text-amber-800 border-amber-300'],
            'confirmed' => ['label' => 'Terkonfirmasi', 'class' => 'bg-sky-50 text-sky-800 border-sky-300'],
            'checked_in' => ['label' => 'Sedang Check-In', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-300'],
            'checked_out' => ['label' => 'Sudah Check-Out', 'class' => 'bg-neutral-100 text-neutral-600 border-neutral-300'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'bg-rose-50 text-rose-700 border-rose-300'],
        ];
        $paymentStatusLabels = [
            'pending' => ['label' => 'Menunggu', 'class' => 'border-amber-300 bg-amber-50 text-amber-800'],
            'verified' => ['label' => 'Terverifikasi', 'class' => 'border-emerald-300 bg-emerald-50 text-emerald-800'],
            'rejected' => ['label' => 'Ditolak', 'class' => 'border-rose-300 bg-rose-50 text-rose-700'],
        ];
        $methodLabels = [
            'cash' => 'Tunai',
            'qris' => 'QRIS',
            'bank_transfer' => 'Transfer Bank',
        ];
        $serviceStatusLabels = [
            'pending' => ['label' => 'Menunggu', 'class' => 'border-amber-300 bg-amber-50 text-amber-800'],
            'in_progress' => ['label' => 'Diproses', 'class' => 'border-sky-300 bg-sky-50 text-sky-800'],
            'completed' => ['label' => 'Selesai', 'class' => 'border-emerald-300 bg-emerald-50 text-emerald-800'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'border-rose-300 bg-rose-50 text-rose-700'],
        ];

        $meta = $statusLabels[$reservation->status] ?? ['label' => ucfirst($reservation->status), 'class' => 'bg-neutral-100 text-neutral-700 border-neutral-300'];
        $verifiedPaid = $reservation->verifiedPaidAmount();
        $remaining = $reservation->remainingBalance();
        $canCheckIn = in_array($reservation->status, ['pending', 'waiting_verification', 'confirmed'], true);
    @endphp

    {{-- Top Header --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="font-mono text-2xl font-semibold text-palatin-text-dark">{{ $reservation->booking_code }}</h2>
                <span class="border px-3 py-0.5 text-xs font-medium {{ $meta['class'] }}">
                    {{ $meta['label'] }}
                </span>
            </div>
            <p class="mt-1 text-xs text-neutral-500">
                Dibuat pada {{ $reservation->created_at?->format('d M Y, H:i') }}
                @if ($reservation->creator)
                    &middot; Oleh {{ $reservation->creator->name }}
                @endif
            </p>
        </div>

        <a href="{{ route('receptionist.reservations.index') }}"
           class="border border-neutral-300 bg-white px-4 py-2 text-sm text-neutral-700 transition hover:border-palatin hover:text-palatin-text-dark">
            &larr; Daftar Reservasi
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Left Main Info --}}
        <div class="space-y-6 lg:col-span-8">
            {{-- Guest & Stay Details --}}
            <section class="border border-neutral-200 border-t-2 border-t-palatin bg-white p-6">
                <h3 class="text-base font-medium text-palatin-text-dark">Informasi Tamu &amp; Kamar</h3>

                <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 text-sm">
                    <div class="space-y-2.5">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Nama Tamu</p>
                            <p class="font-medium text-palatin-text-dark">{{ $reservation->customer_name }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Kontak</p>
                            <p class="text-neutral-700">{{ $reservation->customer_phone }}</p>
                            @if ($reservation->customer_email)
                                <p class="text-xs text-neutral-500">{{ $reservation->customer_email }}</p>
                            @endif
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">No. Identitas (KTP/Paspor)</p>
                            <p class="text-neutral-700">{{ $reservation->customer_id_number ?: '-' }}</p>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Tipe &amp; Unit Kamar</p>
                            <p class="font-medium text-palatin-text-dark">{{ $reservation->roomType?->name ?? '-' }}</p>
                            <p class="text-xs text-neutral-500">
                                {{ $reservation->room ? 'Kamar No. '.$reservation->room->room_number.' (Lantai '.$reservation->room->floor.')' : 'Belum di-assign ke unit kamar' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Jadwal Menginap</p>
                            <p class="text-neutral-700">
                                {{ $reservation->check_in_date?->format('d M Y') }} &ndash; {{ $reservation->check_out_date?->format('d M Y') }}
                            </p>
                            <p class="text-xs text-neutral-500">{{ $reservation->total_nights }} malam &middot; {{ $reservation->total_guests }} tamu</p>
                        </div>
                        @if ($reservation->actual_check_in_at || $reservation->actual_check_out_at)
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Waktu Aktual</p>
                                @if ($reservation->actual_check_in_at)
                                    <p class="text-xs text-emerald-700">Check-In: {{ $reservation->actual_check_in_at->format('d M Y, H:i') }}</p>
                                @endif
                                @if ($reservation->actual_check_out_at)
                                    <p class="text-xs text-neutral-600">Check-Out: {{ $reservation->actual_check_out_at->format('d M Y, H:i') }}</p>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                @if ($reservation->special_requests)
                    <div class="mt-5 border-t border-neutral-100 pt-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Permintaan Khusus</p>
                        <p class="mt-1 text-sm text-neutral-700">{{ $reservation->special_requests }}</p>
                    </div>
                @endif
            </section>

            {{-- Payment History --}}
            <section class="border border-neutral-200 bg-white">
                <div class="border-b border-neutral-200 px-6 py-4">
                    <h3 class="text-base font-medium text-palatin-text-dark">Riwayat Pembayaran</h3>
                </div>

                @if ($reservation->payments->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                            <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                                <tr>
                                    <th class="px-5 py-3">Kode</th>
                                    <th class="px-5 py-3">Metode / Tipe</th>
                                    <th class="px-5 py-3">Nominal</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach ($reservation->payments as $payment)
                                    @php
                                        $pmMeta = $paymentStatusLabels[$payment->status] ?? ['label' => ucfirst($payment->status), 'class' => 'border-neutral-300 bg-neutral-100 text-neutral-700'];
                                    @endphp
                                    <tr>
                                        <td class="px-5 py-3.5">
                                            <p class="font-mono text-xs font-semibold text-palatin-text-dark">{{ $payment->payment_code }}</p>
                                            <p class="text-[11px] text-neutral-400">{{ $payment->paid_at?->format('d M Y H:i') }}</p>
                                        </td>
                                        <td class="px-5 py-3.5 text-xs text-neutral-600">
                                            <p class="font-medium text-palatin-text-dark">{{ $methodLabels[$payment->payment_method] ?? $payment->payment_method }}</p>
                                            <p class="uppercase text-neutral-400">{{ $payment->payment_type }}</p>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 font-medium text-palatin-text-dark">
                                            Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5">
                                            <span class="inline-block border px-2 py-0.5 text-xs font-medium {{ $pmMeta['class'] }}">
                                                {{ $pmMeta['label'] }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                            <div class="inline-flex items-center gap-1.5">
                                                @if ($payment->proofImageUrl())
                                                    <a href="{{ $payment->proofImageUrl() }}" target="_blank"
                                                       class="border border-neutral-300 px-2.5 py-1 text-xs text-neutral-700 hover:border-palatin">
                                                        Bukti
                                                    </a>
                                                @endif
                                                @if ($payment->status === 'pending')
                                                    <form method="POST" action="{{ route('receptionist.payments.verify', $payment) }}">
                                                        @csrf
                                                        <button type="submit" class="bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-emerald-700">
                                                            Verifikasi
                                                        </button>
                                                    </form>
                                                    <form method="POST" action="{{ route('receptionist.payments.reject', $payment) }}"
                                                          onsubmit="return confirm('Tolak pembayaran ini?');">
                                                        @csrf
                                                        <button type="submit" class="border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-600 hover:text-white">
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
                @else
                    <p class="px-6 py-8 text-center text-xs text-neutral-500">Belum ada pembayaran yang tercatat.</p>
                @endif
            </section>

            {{-- Service Orders --}}
            <section class="border border-neutral-200 bg-white">
                <div class="border-b border-neutral-200 px-6 py-4">
                    <h3 class="text-base font-medium text-palatin-text-dark">Layanan &amp; Room Service</h3>
                </div>

                @if ($reservation->serviceOrders->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                            <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                                <tr>
                                    <th class="px-5 py-3">Layanan</th>
                                    <th class="px-5 py-3">Tipe</th>
                                    <th class="px-5 py-3">Subtotal</th>
                                    <th class="px-5 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach ($reservation->serviceOrders as $order)
                                    @php
                                        $osMeta = $serviceStatusLabels[$order->status] ?? ['label' => ucfirst($order->status), 'class' => 'border-neutral-300 bg-neutral-100 text-neutral-700'];
                                    @endphp
                                    <tr>
                                        <td class="px-5 py-3.5">
                                            <p class="font-medium text-palatin-text-dark">
                                                {{ $order->service?->name ?? '-' }} &times; {{ $order->quantity }}
                                            </p>
                                            @if ($order->notes)
                                                <p class="text-xs text-neutral-500">{{ $order->notes }}</p>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-xs text-neutral-500">
                                            {{ $order->order_type === 'booking_addon' ? 'Add-On Booking' : 'Room Service' }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 font-medium text-palatin-text-dark">
                                            Rp {{ number_format($order->subtotal, 0, ',', '.') }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5">
                                            <span class="inline-block border px-2 py-0.5 text-xs font-medium {{ $osMeta['class'] }}">
                                                {{ $osMeta['label'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="px-6 py-8 text-center text-xs text-neutral-500">Belum ada layanan tambahan atau pesanan room service.</p>
                @endif

                {{-- Quick Room Service Form when Checked In --}}
                @if ($reservation->canOrderRoomService() && $roomServices->isNotEmpty())
                    <form method="POST" action="{{ route('receptionist.room-services.store') }}" class="border-t border-neutral-200 bg-palatin-bg-light p-5">
                        @csrf
                        <input type="hidden" name="reservation_id" value="{{ $reservation->id }}">
                        <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-neutral-600">Tambah Pesanan Room Service</p>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                            <div class="sm:col-span-5">
                                <select name="service_id" required class="w-full border border-neutral-300 bg-white px-3 py-2 text-sm focus:border-palatin focus:outline-none">
                                    <option value="">-- Pilih Layanan --</option>
                                    @foreach ($roomServices as $svc)
                                        <option value="{{ $svc->id }}">{{ $svc->name }} (Rp {{ number_format($svc->price, 0, ',', '.') }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <input type="number" name="quantity" value="1" min="1" max="50" required
                                       class="w-full border border-neutral-300 bg-white px-3 py-2 text-sm focus:border-palatin focus:outline-none">
                            </div>
                            <div class="sm:col-span-3">
                                <input type="text" name="notes" placeholder="Catatan..."
                                       class="w-full border border-neutral-300 bg-white px-3 py-2 text-sm focus:border-palatin focus:outline-none">
                            </div>
                            <div class="sm:col-span-2">
                                <button type="submit" class="w-full bg-palatin-bg-elevated px-3 py-2 text-sm font-medium text-white hover:bg-palatin-button-light">
                                    Tambah
                                </button>
                            </div>
                        </div>
                    </form>
                @endif
            </section>
        </div>

        {{-- Right Actions & Billing Column --}}
        <div class="space-y-6 lg:col-span-4">
            {{-- Billing Summary --}}
            <section class="border border-neutral-200 border-t-2 border-t-palatin-bg-elevated bg-white p-6">
                <h3 class="text-base font-medium text-palatin-text-dark">Ringkasan Tagihan</h3>

                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-neutral-500">Kamar ({{ $reservation->total_nights }} mlm)</dt>
                        <dd class="font-medium text-palatin-text-dark">Rp {{ number_format($reservation->room_subtotal, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-neutral-500">Layanan / Room Service</dt>
                        <dd class="font-medium text-palatin-text-dark">Rp {{ number_format($reservation->service_subtotal, 0, ',', '.') }}</dd>
                    </div>
                    @if ($reservation->discount_amount > 0)
                        <div class="flex justify-between text-emerald-700">
                            <dt>Diskon {{ $reservation->voucher ? '('.$reservation->voucher->code.')' : '' }}</dt>
                            <dd>- Rp {{ number_format($reservation->discount_amount, 0, ',', '.') }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between border-t border-neutral-200 pt-2.5 text-base font-semibold">
                        <dt>Grand Total</dt>
                        <dd>Rp {{ number_format($reservation->grand_total, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between text-xs text-emerald-700">
                        <dt>Sudah Dibayar (Verified)</dt>
                        <dd class="font-semibold">Rp {{ number_format($verifiedPaid, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between border-t border-neutral-100 pt-2 text-sm font-semibold {{ $remaining > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                        <dt>Sisa Tagihan</dt>
                        <dd>Rp {{ number_format($remaining, 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Front Office Action: Check-In --}}
            @if ($canCheckIn)
                <section class="border border-neutral-200 border-t-2 border-t-emerald-600 bg-white p-6">
                    <h3 class="text-base font-medium text-palatin-text-dark">Proses Check-In</h3>
                    <p class="mt-1 text-xs text-neutral-500">Pilih unit kamar yang tersedia untuk menempatkan tamu.</p>

                    <form method="POST" action="{{ route('receptionist.reservations.check-in', $reservation) }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="room_id" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                Unit Kamar <span class="text-rose-600">*</span>
                            </label>
                            <select id="room_id" name="room_id" required
                                    class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light px-3 py-2 text-sm focus:border-palatin focus:bg-white focus:outline-none">
                                <option value="">-- Pilih Kamar --</option>
                                @foreach ($assignableRooms as $room)
                                    <option value="{{ $room->id }}">Kamar {{ $room->room_number }} (Lantai {{ $room->floor }})</option>
                                @endforeach
                            </select>
                            @error('room_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="checkin_id_number" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                No. KTP / Identitas
                            </label>
                            <input id="checkin_id_number" name="customer_id_number" type="text"
                                   value="{{ old('customer_id_number', $reservation->customer_id_number) }}"
                                   placeholder="Verifikasi identitas tamu"
                                   class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light px-3 py-2 text-sm focus:border-palatin focus:bg-white focus:outline-none">
                        </div>

                        <button type="submit" @disabled($assignableRooms->isEmpty())
                                class="w-full bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                            Konfirmasi Check-In
                        </button>
                    </form>
                </section>
            @endif

            {{-- Front Office Action: Check-Out --}}
            @if ($reservation->status === 'checked_in')
                <section class="border border-neutral-200 border-t-2 border-t-palatin bg-white p-6">
                    <h3 class="text-base font-medium text-palatin-text-dark">Proses Check-Out</h3>
                    @if ($remaining > 0.01)
                        <p class="mt-2 border-l-2 border-rose-500 bg-rose-50 px-3 py-2 text-xs text-rose-800">
                            Masih ada sisa tagihan <strong>Rp {{ number_format($remaining, 0, ',', '.') }}</strong>. Catat pelunasan di bawah sebelum Check-Out.
                        </p>
                    @else
                        <p class="mt-1 text-xs text-neutral-500">
                            Tagihan sudah lunas. Status kamar akan otomatis berubah menjadi <strong>Dibersihkan (Cleaning)</strong>.
                        </p>
                    @endif

                    <form method="POST" action="{{ route('receptionist.reservations.check-out', $reservation) }}" class="mt-4"
                          onsubmit="return confirm('Proses Check-Out untuk {{ addslashes($reservation->customer_name) }}?');">
                        @csrf
                        <button type="submit"
                                class="w-full bg-palatin-button-light px-4 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
                            Proses Check-Out
                        </button>
                    </form>
                </section>
            @endif

            {{-- Direct Payment Form (when balance remaining & active) --}}
            @if ($remaining > 0.01 && ! in_array($reservation->status, ['cancelled', 'checked_out'], true))
                <section class="border border-neutral-200 bg-white p-6">
                    <h3 class="text-base font-medium text-palatin-text-dark">Catat Pembayaran Langsung</h3>
                    <form method="POST" action="{{ route('receptionist.payments.store', $reservation) }}" class="mt-4 space-y-3.5">
                        @csrf
                        <div>
                            <label for="pay_amount" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                Nominal (Rp) <span class="text-rose-600">*</span>
                            </label>
                            <input id="pay_amount" name="amount" type="number" step="any" min="{{ $remaining < 1000 ? 1 : 1000 }}" max="{{ $remaining }}"
                                   value="{{ old('amount', round($remaining, 2)) }}" required
                                   class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light px-3 py-2 text-sm focus:border-palatin focus:bg-white focus:outline-none">
                            @error('amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="pay_type" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">Tipe</label>
                                <select id="pay_type" name="payment_type" class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light px-2.5 py-2 text-sm focus:border-palatin focus:outline-none">
                                    <option value="settlement">Pelunasan</option>
                                    <option value="full">Full</option>
                                    <option value="dp">DP</option>
                                </select>
                            </div>
                            <div>
                                <label for="pay_method" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">Metode</label>
                                <select id="pay_method" name="payment_method" class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light px-2.5 py-2 text-sm focus:border-palatin focus:outline-none">
                                    <option value="cash">Tunai</option>
                                    <option value="qris">QRIS</option>
                                    <option value="bank_transfer">Transfer</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="pay_notes" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">Catatan</label>
                            <input id="pay_notes" name="notes" type="text" placeholder="Opsional"
                                   class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light px-3 py-2 text-sm focus:border-palatin focus:bg-white focus:outline-none">
                        </div>

                        <button type="submit" class="w-full bg-palatin-bg-elevated px-4 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-light">
                            Simpan Pembayaran
                        </button>
                    </form>
                </section>
            @endif

            {{-- Cancel Reservation --}}
            @if ($reservation->canBeCancelled())
                <section class="border border-rose-200 bg-white p-5">
                    <form method="POST" action="{{ route('receptionist.reservations.cancel', $reservation) }}"
                          onsubmit="return confirm('Yakin ingin membatalkan reservasi {{ addslashes($reservation->booking_code) }}?');">
                        @csrf
                        <button type="submit"
                                class="w-full border border-rose-300 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-rose-700 transition hover:bg-rose-600 hover:text-white">
                            Batalkan Reservasi
                        </button>
                    </form>
                </section>
            @endif
        </div>
    </div>
@endsection
